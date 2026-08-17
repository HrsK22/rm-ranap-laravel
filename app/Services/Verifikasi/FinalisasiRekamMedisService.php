<?php

namespace App\Services\Verifikasi;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use App\Models\ResumeMedis;
use App\Models\User;
use App\Services\Blockchain\RekamMedisFinalizationVerifierService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class FinalisasiRekamMedisService
{
    public function __construct(
        private readonly RekamMedisFinalizationVerifierService $blockchainVerifier
    ) {}

    /**
     * Mengambil antrean Rekam Medis untuk Kepala Ruangan.
     */
    public function getPaginatedList(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $search = trim(
            (string) $search
        );

        return Pendaftaran::query()
            ->with([
                'pasien',
                'dpjp',
                'kasur.ruangan',
                'resumeMedis',
                'rekamMedisBlockchain.verifikatorDpjp',
            ])
            ->where(
                'status_perawatan',
                'Selesai'
            )
            ->whereHas(
                'resumeMedis'
            )
            ->whereHas(
                'rekamMedisBlockchain',
                function ($query) {
                    $query
                        ->whereNotNull(
                            'verified_by_dpjp'
                        )
                        ->whereNotNull(
                            'verified_at_dpjp'
                        );
                }
            )
            ->when(
                $search !== '',
                function ($query) use ($search) {
                    $query->where(
                        function ($query) use ($search) {
                            $query
                                ->where(
                                    'no_registrasi',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'pasien',
                                    function ($query) use ($search) {
                                        $query
                                            ->where(
                                                'nama_lengkap',
                                                'like',
                                                "%{$search}%"
                                            )
                                            ->orWhere(
                                                'no_rm',
                                                'like',
                                                "%{$search}%"
                                            );
                                    }
                                );
                        }
                    );
                }
            )
            ->orderByDesc(
                'tanggal_keluar'
            )
            ->paginate(
                $perPage
            )
            ->withQueryString();
    }

    /**
     * Mengambil detail Rekam Medis untuk Kepala Ruangan.
     */
    public function getDetail(
        Pendaftaran $pendaftaran,
        User $karu
    ): Pendaftaran {
        $this->ensureKepalaRuangan(
            $karu
        );

        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',

            'cppts' => function ($query) {
                $query
                    ->with([
                        'pembuat',
                        'verifikator',
                        'cpptAsal',
                    ])
                    ->orderBy('cppt_ke')
                    ->orderBy('versi');
            },

            'cpptsAktif' => function ($query) {
                $query
                    ->with([
                        'pembuat',
                        'verifikator',
                    ])
                    ->orderBy('cppt_ke')
                    ->orderBy('versi');
            },

            'resumeMedis.diagnosis',
            'resumeMedis.tindakan',

            'resumeMedisRiwayat' => function ($query) {
                $query->with([
                    'diagnosis',
                    'tindakan',
                    'resumeAsal',
                ]);
            },

            'rekamMedisBlockchain.verifikatorDpjp',
            'rekamMedisBlockchain.finalizerKaru',

            'riwayatVerifikasiRekamMedis.verifikatorDpjp',
        ]);

        if (
            $pendaftaran->status_perawatan
            !== 'Selesai'
        ) {
            throw new RuntimeException(
                'Rekam Medis belum dapat diproses karena perawatan pasien belum selesai.'
            );
        }

        if (!$pendaftaran->resumeMedis) {
            throw new RuntimeException(
                'Resume Medis aktif belum tersedia.'
            );
        }

        if (
            !$pendaftaran->rekamMedisBlockchain
            ||
            $pendaftaran
                ->rekamMedisBlockchain
                ->verified_by_dpjp === null
            ||
            $pendaftaran
                ->rekamMedisBlockchain
                ->verified_at_dpjp === null
        ) {
            throw new RuntimeException(
                'Verifikasi Rekam Medis oleh DPJP belum tersedia.'
            );
        }

        return $pendaftaran;
    }

    /**
     * Menyiapkan finalisasi Rekam Medis.
     *
     * Belum terdapat transaksi blockchain pada tahap ini.
     */
    public function prepareFinalization(
        Pendaftaran $pendaftaran,
        User $karu
    ): array {
        $this->ensureKepalaRuangan(
            $karu
        );

        $this->ensureWalletKaru(
            $karu
        );

        return DB::transaction(
            function () use (
                $pendaftaran,
                $karu
            ) {
                /*
                |--------------------------------------------------------------------------
                | 1. Lock Pendaftaran
                |--------------------------------------------------------------------------
                */

                $lockedPendaftaran =
                    Pendaftaran::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $pendaftaran->id_pendaftaran
                        );

                /*
                |--------------------------------------------------------------------------
                | 2. Lock current-state Rekam Medis
                |--------------------------------------------------------------------------
                */

                $rekamMedis =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $lockedPendaftaran
                                ->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                if (!$rekamMedis) {
                    throw new RuntimeException(
                        'Verifikasi Rekam Medis oleh DPJP belum tersedia.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | 3. Lock CPPT aktif
                |--------------------------------------------------------------------------
                */

                $cppts =
                    Cppt::query()
                        ->where(
                            'id_pendaftaran',
                            $lockedPendaftaran
                                ->id_pendaftaran
                        )
                        ->where(
                            'is_active',
                            true
                        )
                        ->orderBy(
                            'cppt_ke'
                        )
                        ->orderBy(
                            'versi'
                        )
                        ->lockForUpdate()
                        ->get();

                /*
                |--------------------------------------------------------------------------
                | 4. Lock Resume Medis aktif
                |--------------------------------------------------------------------------
                */

                $resume =
                    ResumeMedis::query()
                        ->where(
                            'id_pendaftaran',
                            $lockedPendaftaran
                                ->id_pendaftaran
                        )
                        ->where(
                            'is_active',
                            true
                        )
                        ->orderByDesc(
                            'id_resume'
                        )
                        ->lockForUpdate()
                        ->first();

                if ($resume) {
                    $resume->load([
                        'diagnosis',
                        'tindakan',
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | 5. Validasi readiness
                |--------------------------------------------------------------------------
                */

                $this->validateReadiness(
                    $lockedPendaftaran,
                    $rekamMedis,
                    $cppts,
                    $resume
                );

                /*
                |--------------------------------------------------------------------------
                | 6. Bentuk snapshot final
                |--------------------------------------------------------------------------
                */

                $snapshot =
                    $this->buildSnapshot(
                        $lockedPendaftaran,
                        $rekamMedis,
                        $cppts,
                        $resume
                    );

                /*
                |--------------------------------------------------------------------------
                | 7. Buat lock finalisasi
                |--------------------------------------------------------------------------
                */

                $lockToken =
                    (string) Str::uuid();

                $rekamMedis->update([
                    'status_finalisasi' =>
                        'processing',

                    'locked_at' =>
                        now(),

                    'lock_token' =>
                        $lockToken,
                ]);

                /*
                |--------------------------------------------------------------------------
                | 8. Data untuk frontend Ethers.js
                |--------------------------------------------------------------------------
                */

                return [
                    'lock_token' =>
                        $lockToken,

                    'wallet_karu' =>
                        strtolower(
                            $karu->wallet_address
                        ),

                    'contract_address' =>
                        (string) config(
                            'blockchain.contract_address'
                        ),

                    'chain_id' =>
                        (int) config(
                            'blockchain.chain_id'
                        ),

                    'snapshot' =>
                        $snapshot,
                ];
            }
        );
    }

    /**
     * Mencatat transaction hash setelah transaksi
     * berhasil dibroadcast oleh MetaMask.
     */
    public function registerSubmittedTransaction(
        Pendaftaran $pendaftaran,
        User $karu,
        string $lockToken,
        string $txHash
    ): void {
        $this->ensureKepalaRuangan(
            $karu
        );

        $this->ensureWalletKaru(
            $karu
        );

        $lockToken = trim(
            $lockToken
        );

        $txHash = strtolower(
            trim(
                $txHash
            )
        );

        if ($lockToken === '') {
            throw new RuntimeException(
                'Lock token finalisasi tidak valid.'
            );
        }

        if (
            !preg_match(
                '/^0x[a-f0-9]{64}$/',
                $txHash
            )
        ) {
            throw new RuntimeException(
                'Transaction hash finalisasi tidak valid.'
            );
        }

        $walletKaru = strtolower(
            trim(
                (string) $karu->wallet_address
            )
        );

        DB::transaction(
            function () use (
                $pendaftaran,
                $lockToken,
                $txHash,
                $walletKaru
            ) {
                $rekamMedis =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $pendaftaran
                                ->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                if (!$rekamMedis) {
                    throw new RuntimeException(
                        'Data proses finalisasi Rekam Medis tidak ditemukan.'
                    );
                }

                /*
                 * Idempotent apabila request frontend
                 * terulang dengan data transaksi yang sama.
                 */
                if (
                    $rekamMedis->status_finalisasi
                    === 'submitted'
                ) {
                    if (
                        !hash_equals(
                            (string) $rekamMedis
                                ->lock_token,
                            $lockToken
                        )
                        ||
                        strtolower(
                            (string) $rekamMedis
                                ->tx_hash
                        )
                        !== $txHash
                        ||
                        strtolower(
                            (string) $rekamMedis
                                ->wallet_karu
                        )
                        !== $walletKaru
                    ) {
                        throw new RuntimeException(
                            'Data transaksi submitted tidak sesuai dengan proses finalisasi yang aktif.'
                        );
                    }

                    return;
                }

                if (
                    $rekamMedis->status_finalisasi
                    !== 'processing'
                ) {
                    throw new RuntimeException(
                        match (
                            $rekamMedis
                                ->status_finalisasi
                        ) {
                            'idle' =>
                                'Proses finalisasi Rekam Medis belum disiapkan.',

                            'finalized' =>
                                'Rekam Medis sudah difinalisasi.',

                            default =>
                                'Status finalisasi Rekam Medis tidak valid.',
                        }
                    );
                }

                if (
                    $rekamMedis->locked_at === null
                    ||
                    $rekamMedis->lock_token === null
                ) {
                    throw new RuntimeException(
                        'Lock finalisasi Rekam Medis tidak tersedia.'
                    );
                }

                if (
                    !hash_equals(
                        (string) $rekamMedis
                            ->lock_token,
                        $lockToken
                    )
                ) {
                    throw new RuntimeException(
                        'Lock token finalisasi Rekam Medis tidak sesuai.'
                    );
                }

                if (
                    $rekamMedis->tx_hash !== null
                    ||
                    $rekamMedis->tx_submitted_at
                    !== null
                ) {
                    throw new RuntimeException(
                        'Data transaksi finalisasi tidak konsisten dengan status processing.'
                    );
                }

                $txSudahDigunakan =
                    RekamMedisBlockchain::query()
                        ->where(
                            'tx_hash',
                            $txHash
                        )
                        ->where(
                            'id_rm_blockchain',
                            '!=',
                            $rekamMedis
                                ->id_rm_blockchain
                        )
                        ->exists();

                if ($txSudahDigunakan) {
                    throw new RuntimeException(
                        'Transaction hash finalisasi sudah digunakan oleh Rekam Medis lain.'
                    );
                }

                $rekamMedis->update([
                    'status_finalisasi' =>
                        'submitted',

                    'wallet_karu' =>
                        $walletKaru,

                    'tx_hash' =>
                        $txHash,

                    'tx_submitted_at' =>
                        now(),
                ]);
            }
        );
    }

    /**
     * Melepas lock apabila proses dibatalkan
     * sebelum transaction hash tersedia.
     */
    public function cancelProcessing(
        Pendaftaran $pendaftaran,
        User $karu,
        string $lockToken
    ): void {
        $this->ensureKepalaRuangan(
            $karu
        );

        $lockToken = trim(
            $lockToken
        );

        if ($lockToken === '') {
            throw new RuntimeException(
                'Lock token finalisasi tidak valid.'
            );
        }

        DB::transaction(
            function () use (
                $pendaftaran,
                $lockToken
            ) {
                $rekamMedis =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $pendaftaran
                                ->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                if (!$rekamMedis) {
                    throw new RuntimeException(
                        'Data proses finalisasi Rekam Medis tidak ditemukan.'
                    );
                }

                /*
                 * Pembatalan yang terulang setelah lock
                 * sudah dilepas dapat dianggap selesai.
                 */
                if (
                    $rekamMedis->status_finalisasi
                    === 'idle'
                    &&
                    $rekamMedis->locked_at === null
                    &&
                    $rekamMedis->lock_token === null
                ) {
                    return;
                }

                if (
                    $rekamMedis->status_finalisasi
                    !== 'processing'
                ) {
                    throw new RuntimeException(
                        $rekamMedis->status_finalisasi
                        === 'submitted'
                            ? 'Transaksi finalisasi sudah dikirim ke blockchain dan tidak dapat dibatalkan sebagai proses biasa.'
                            : 'Proses finalisasi Rekam Medis tidak dapat dibatalkan pada status saat ini.'
                    );
                }

                if (
                    $rekamMedis->locked_at === null
                    ||
                    $rekamMedis->lock_token === null
                ) {
                    throw new RuntimeException(
                        'Lock finalisasi Rekam Medis tidak tersedia.'
                    );
                }

                if (
                    !hash_equals(
                        (string) $rekamMedis
                            ->lock_token,
                        $lockToken
                    )
                ) {
                    throw new RuntimeException(
                        'Lock token finalisasi Rekam Medis tidak sesuai.'
                    );
                }

                if (
                    $rekamMedis->tx_hash !== null
                    ||
                    $rekamMedis->tx_submitted_at
                    !== null
                ) {
                    throw new RuntimeException(
                        'Finalisasi tidak dapat dibatalkan karena transaction hash sudah tersedia.'
                    );
                }

                $rekamMedis->update([
                    'status_finalisasi' =>
                        'idle',

                    'locked_at' =>
                        null,

                    'lock_token' =>
                        null,

                    'wallet_karu' =>
                        null,

                    'tx_hash' =>
                        null,

                    'tx_submitted_at' =>
                        null,
                ]);
            }
        );
    }

    /**
     * Menyelesaikan finalisasi setelah transaction hash
     * berhasil dibroadcast dan tercatat sebagai submitted.
     *
     * Verifikasi RPC dilakukan di luar DB transaction.
     */
    public function finalizeSubmittedTransaction(
        Pendaftaran $pendaftaran,
        User $karu,
        string $lockToken
    ): array {
        $this->ensureKepalaRuangan(
            $karu
        );

        $lockToken = trim(
            $lockToken
        );

        if ($lockToken === '') {
            throw new RuntimeException(
                'Lock token finalisasi tidak valid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Ambil state submitted dan snapshot MySQL
        |--------------------------------------------------------------------------
        */

        $prepared =
            DB::transaction(
                function () use (
                    $pendaftaran,
                    $karu,
                    $lockToken
                ) {
                    $lockedPendaftaran =
                        Pendaftaran::query()
                            ->lockForUpdate()
                            ->findOrFail(
                                $pendaftaran
                                    ->id_pendaftaran
                            );

                    $rekamMedis =
                        RekamMedisBlockchain::query()
                            ->where(
                                'id_pendaftaran',
                                $lockedPendaftaran
                                    ->id_pendaftaran
                            )
                            ->lockForUpdate()
                            ->first();

                    if (!$rekamMedis) {
                        throw new RuntimeException(
                            'Data finalisasi Rekam Medis tidak ditemukan.'
                        );
                    }

                    /*
                     * Idempotent jika request konfirmasi
                     * terulang setelah finalisasi sukses.
                     */
                    if (
                        $rekamMedis
                            ->status_finalisasi
                        === 'finalized'
                    ) {
                        if (
                            (int) $rekamMedis
                                ->finalized_by_karu
                            !==
                            (int) $karu->id_user
                        ) {
                            throw new RuntimeException(
                                'Rekam Medis telah difinalisasi oleh Kepala Ruangan lain.'
                            );
                        }

                        return [
                            'already_finalized' =>
                                true,

                            'tx_hash' =>
                                $rekamMedis
                                    ->tx_hash,

                            'wallet_karu' =>
                                $rekamMedis
                                    ->wallet_karu,

                            'finalized_at' =>
                                $rekamMedis
                                    ->finalized_at,
                        ];
                    }

                    $this->ensureWalletKaru(
                        $karu
                    );

                    $this->validateSubmittedState(
                        $rekamMedis,
                        $lockToken
                    );

                    $this->ensureSubmittedWalletMatchesKaru(
                        $rekamMedis,
                        $karu
                    );

                    $cppts =
                        Cppt::query()
                            ->where(
                                'id_pendaftaran',
                                $lockedPendaftaran
                                    ->id_pendaftaran
                            )
                            ->where(
                                'is_active',
                                true
                            )
                            ->orderBy(
                                'cppt_ke'
                            )
                            ->orderBy(
                                'versi'
                            )
                            ->lockForUpdate()
                            ->get();

                    $resume =
                        ResumeMedis::query()
                            ->where(
                                'id_pendaftaran',
                                $lockedPendaftaran
                                    ->id_pendaftaran
                            )
                            ->where(
                                'is_active',
                                true
                            )
                            ->orderByDesc(
                                'id_resume'
                            )
                            ->lockForUpdate()
                            ->first();

                    if (!$resume) {
                        throw new RuntimeException(
                            'Resume Medis aktif tidak ditemukan.'
                        );
                    }

                    $resume->load([
                        'diagnosis',
                        'tindakan',
                    ]);

                    $this->validateClinicalState(
                        $lockedPendaftaran,
                        $rekamMedis,
                        $cppts,
                        $resume
                    );

                    return [
                        'already_finalized' =>
                            false,

                        'tx_hash' =>
                            strtolower(
                                (string) $rekamMedis
                                    ->tx_hash
                            ),

                        'wallet_karu' =>
                            strtolower(
                                (string) $rekamMedis
                                    ->wallet_karu
                            ),

                        'snapshot' =>
                            $this->buildSnapshot(
                                $lockedPendaftaran,
                                $rekamMedis,
                                $cppts,
                                $resume
                            ),
                    ];
                }
            );

        if (
            $prepared['already_finalized']
            ?? false
        ) {
            return [
                'tx_hash' =>
                    $prepared['tx_hash'],

                'wallet_karu' =>
                    $prepared['wallet_karu'],

                'finalized_at' =>
                    $prepared['finalized_at'],
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Verifikasi transaksi dan state blockchain
        |--------------------------------------------------------------------------
        */

        $verification =
            $this->blockchainVerifier
                ->verifyFinalization(
                    txHash:
                        $prepared['tx_hash'],

                    walletKaru:
                        $prepared['wallet_karu'],

                    expectedSnapshot:
                        $prepared['snapshot']
                );

        /*
        |--------------------------------------------------------------------------
        | 3. Setelah blockchain valid, commit finalized
        |--------------------------------------------------------------------------
        */

        return DB::transaction(
            function () use (
                $pendaftaran,
                $karu,
                $lockToken,
                $prepared,
                $verification
            ) {
                $lockedPendaftaran =
                    Pendaftaran::query()
                        ->lockForUpdate()
                        ->findOrFail(
                            $pendaftaran
                                ->id_pendaftaran
                        );

                $rekamMedis =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $lockedPendaftaran
                                ->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                if (!$rekamMedis) {
                    throw new RuntimeException(
                        'Data finalisasi Rekam Medis tidak ditemukan.'
                    );
                }

                /*
                 * Request paralel mungkin sudah
                 * menyelesaikan finalisasi dengan tx yang sama.
                 */
                if (
                    $rekamMedis
                        ->status_finalisasi
                    === 'finalized'
                ) {
                    if (
                        strtolower(
                            (string) $rekamMedis
                                ->tx_hash
                        )
                        !== $prepared[
                            'tx_hash'
                        ]
                    ) {
                        throw new RuntimeException(
                            'Transaction hash finalized tidak sesuai.'
                        );
                    }

                    return [
                        'tx_hash' =>
                            $rekamMedis
                                ->tx_hash,

                        'wallet_karu' =>
                            $rekamMedis
                                ->wallet_karu,

                        'finalized_at' =>
                            $rekamMedis
                                ->finalized_at,
                    ];
                }

                $this->validateSubmittedState(
                    $rekamMedis,
                    $lockToken
                );

                $this->ensureSubmittedWalletMatchesKaru(
                    $rekamMedis,
                    $karu
                );

                if (
                    strtolower(
                        (string) $rekamMedis
                            ->tx_hash
                    )
                    !== $prepared[
                        'tx_hash'
                    ]
                ) {
                    throw new RuntimeException(
                        'Transaction hash berubah selama proses verifikasi blockchain.'
                    );
                }

                if (
                    strtolower(
                        (string) $rekamMedis
                            ->wallet_karu
                    )
                    !== $prepared[
                        'wallet_karu'
                    ]
                ) {
                    throw new RuntimeException(
                        'Wallet Kepala Ruangan berubah selama proses verifikasi blockchain.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | 4. Bangun ulang snapshot sebelum commit
                |--------------------------------------------------------------------------
                */

                $cppts =
                    Cppt::query()
                        ->where(
                            'id_pendaftaran',
                            $lockedPendaftaran
                                ->id_pendaftaran
                        )
                        ->where(
                            'is_active',
                            true
                        )
                        ->orderBy(
                            'cppt_ke'
                        )
                        ->orderBy(
                            'versi'
                        )
                        ->lockForUpdate()
                        ->get();

                $resume =
                    ResumeMedis::query()
                        ->where(
                            'id_pendaftaran',
                            $lockedPendaftaran
                                ->id_pendaftaran
                        )
                        ->where(
                            'is_active',
                            true
                        )
                        ->orderByDesc(
                            'id_resume'
                        )
                        ->lockForUpdate()
                        ->first();

                if (!$resume) {
                    throw new RuntimeException(
                        'Resume Medis aktif tidak ditemukan saat penyelesaian finalisasi.'
                    );
                }

                $resume->load([
                    'diagnosis',
                    'tindakan',
                ]);

                $this->validateClinicalState(
                    $lockedPendaftaran,
                    $rekamMedis,
                    $cppts,
                    $resume
                );

                $currentSnapshot =
                    $this->buildSnapshot(
                        $lockedPendaftaran,
                        $rekamMedis,
                        $cppts,
                        $resume
                    );

                if (
                    $currentSnapshot
                    !== $prepared['snapshot']
                ) {
                    throw new RuntimeException(
                        'Snapshot MySQL berubah selama proses finalisasi blockchain.'
                    );
                }

                /*
                 * Gunakan timestamp finalisasi dari blockchain.
                 */
                $finalizedAt =
                    now()->setTimestamp(
                        (int) $verification[
                            'waktu_finalisasi'
                        ]
                    );

                $rekamMedis->update([
                    'status_finalisasi' =>
                        'finalized',

                    'finalized_by_karu' =>
                        $karu->id_user,

                    'finalized_at' =>
                        $finalizedAt,

                    'locked_at' =>
                        null,

                    'lock_token' =>
                        null,
                ]);

                return [
                    'tx_hash' =>
                        $rekamMedis
                            ->tx_hash,

                    'wallet_karu' =>
                        $rekamMedis
                            ->wallet_karu,

                    'finalized_at' =>
                        $rekamMedis
                            ->finalized_at,
                ];
            }
        );
    }

    /**
     * Melepaskan state submitted apabila transaksi
     * telah terbukti gagal/revert pada blockchain.
     */
    public function releaseFailedSubmission(
        Pendaftaran $pendaftaran,
        User $karu,
        string $lockToken
    ): array {
        $this->ensureKepalaRuangan(
            $karu
        );

        $this->ensureWalletKaru(
            $karu
        );

        $lockToken = trim(
            $lockToken
        );

        if ($lockToken === '') {
            throw new RuntimeException(
                'Lock token finalisasi tidak valid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Ambil state submitted dan snapshot MySQL
        |--------------------------------------------------------------------------
        */

        $prepared =
            DB::transaction(
                function () use (
                    $pendaftaran,
                    $karu,
                    $lockToken
                ) {
                    $lockedPendaftaran =
                        Pendaftaran::query()
                            ->lockForUpdate()
                            ->findOrFail(
                                $pendaftaran
                                    ->id_pendaftaran
                            );

                    $rekamMedis =
                        RekamMedisBlockchain::query()
                            ->where(
                                'id_pendaftaran',
                                $lockedPendaftaran
                                    ->id_pendaftaran
                            )
                            ->lockForUpdate()
                            ->first();

                    if (!$rekamMedis) {
                        throw new RuntimeException(
                            'Data finalisasi Rekam Medis tidak ditemukan.'
                        );
                    }

                    /*
                     * Idempotent jika release sebelumnya
                     * sudah berhasil.
                     */
                    if (
                        $rekamMedis->status_finalisasi
                            === 'idle'
                        &&
                        $rekamMedis->locked_at
                            === null
                        &&
                        $rekamMedis->lock_token
                            === null
                        &&
                        $rekamMedis->tx_hash
                            === null
                        &&
                        $rekamMedis->tx_submitted_at
                            === null
                    ) {
                        return [
                            'already_released' =>
                                true,
                        ];
                    }

                    $this->validateSubmittedState(
                        $rekamMedis,
                        $lockToken
                    );

                    $this->ensureSubmittedWalletMatchesKaru(
                        $rekamMedis,
                        $karu
                    );

                    $cppts =
                        Cppt::query()
                            ->where(
                                'id_pendaftaran',
                                $lockedPendaftaran
                                    ->id_pendaftaran
                            )
                            ->where(
                                'is_active',
                                true
                            )
                            ->orderBy(
                                'cppt_ke'
                            )
                            ->orderBy(
                                'versi'
                            )
                            ->lockForUpdate()
                            ->get();

                    $resume =
                        ResumeMedis::query()
                            ->where(
                                'id_pendaftaran',
                                $lockedPendaftaran
                                    ->id_pendaftaran
                            )
                            ->where(
                                'is_active',
                                true
                            )
                            ->orderByDesc(
                                'id_resume'
                            )
                            ->lockForUpdate()
                            ->first();

                    if (!$resume) {
                        throw new RuntimeException(
                            'Resume Medis aktif tidak ditemukan.'
                        );
                    }

                    $resume->load([
                        'diagnosis',
                        'tindakan',
                    ]);

                    $this->validateClinicalState(
                        $lockedPendaftaran,
                        $rekamMedis,
                        $cppts,
                        $resume
                    );

                    return [
                        'already_released' =>
                            false,

                        'tx_hash' =>
                            strtolower(
                                (string) $rekamMedis
                                    ->tx_hash
                            ),

                        'wallet_karu' =>
                            strtolower(
                                (string) $rekamMedis
                                    ->wallet_karu
                            ),

                        'snapshot' =>
                            $this->buildSnapshot(
                                $lockedPendaftaran,
                                $rekamMedis,
                                $cppts,
                                $resume
                            ),
                    ];
                }
            );

        if (
            $prepared['already_released']
            ?? false
        ) {
            return [
                'released' =>
                    true,

                'failed_tx_hash' =>
                    null,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Backend harus membuktikan receipt = revert
        |--------------------------------------------------------------------------
        */

        $verification =
            $this->blockchainVerifier
                ->verifyFailedFinalization(
                    txHash:
                        $prepared['tx_hash'],

                    walletKaru:
                        $prepared['wallet_karu'],

                    expectedSnapshot:
                        $prepared['snapshot']
                );

        /*
        |--------------------------------------------------------------------------
        | 3. Release submitted setelah tx terbukti gagal
        |--------------------------------------------------------------------------
        */

        return DB::transaction(
            function () use (
                $pendaftaran,
                $karu,
                $lockToken,
                $prepared,
                $verification
            ) {
                $rekamMedis =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $pendaftaran
                                ->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                if (!$rekamMedis) {
                    throw new RuntimeException(
                        'Data finalisasi Rekam Medis tidak ditemukan.'
                    );
                }

                if (
                    $rekamMedis->status_finalisasi
                        === 'idle'
                    &&
                    $rekamMedis->locked_at
                        === null
                    &&
                    $rekamMedis->lock_token
                        === null
                    &&
                    $rekamMedis->tx_hash
                        === null
                    &&
                    $rekamMedis->tx_submitted_at
                        === null
                ) {
                    return [
                        'released' =>
                            true,

                        'failed_tx_hash' =>
                            $prepared['tx_hash'],
                    ];
                }

                $this->validateSubmittedState(
                    $rekamMedis,
                    $lockToken
                );

                $this->ensureSubmittedWalletMatchesKaru(
                    $rekamMedis,
                    $karu
                );

                if (
                    strtolower(
                        (string) $rekamMedis
                            ->tx_hash
                    )
                    !== $prepared[
                        'tx_hash'
                    ]
                ) {
                    throw new RuntimeException(
                        'Transaction hash berubah selama verifikasi transaksi gagal.'
                    );
                }

                if (
                    strtolower(
                        (string) $rekamMedis
                            ->wallet_karu
                    )
                    !== $prepared[
                        'wallet_karu'
                    ]
                ) {
                    throw new RuntimeException(
                        'Wallet Kepala Ruangan berubah selama verifikasi transaksi gagal.'
                    );
                }

                if (
                    ($verification['status'] ?? null)
                    !== 'reverted'
                ) {
                    throw new RuntimeException(
                        'Hasil verifikasi transaksi gagal tidak valid.'
                    );
                }

                /*
                 * Verifikasi DPJP tetap dipertahankan.
                 * Hanya percobaan finalisasi yang dilepas.
                 */
                $rekamMedis->update([
                    'status_finalisasi' =>
                        'idle',

                    'locked_at' =>
                        null,

                    'lock_token' =>
                        null,

                    'wallet_karu' =>
                        null,

                    'tx_hash' =>
                        null,

                    'tx_submitted_at' =>
                        null,

                    'finalized_by_karu' =>
                        null,

                    'finalized_at' =>
                        null,
                ]);

                return [
                    'released' =>
                        true,

                    'failed_tx_hash' =>
                        $prepared['tx_hash'],
                ];
            }
        );
    }

    /**
     * Memastikan wallet transaksi submitted sesuai
     * dengan wallet aktif Kepala Ruangan yang login.
     */
    private function ensureSubmittedWalletMatchesKaru(
        RekamMedisBlockchain $rekamMedis,
        User $karu
    ): void {
        $this->ensureWalletKaru(
            $karu
        );

        $walletAktif = strtolower(
            trim(
                (string) $karu->wallet_address
            )
        );

        $walletSubmitted = strtolower(
            trim(
                (string) $rekamMedis->wallet_karu
            )
        );

        if (
            $walletSubmitted === ''
            ||
            $walletAktif !== $walletSubmitted
        ) {
            throw new RuntimeException(
                'Wallet transaksi finalisasi tidak sesuai dengan wallet aktif Kepala Ruangan.'
            );
        }
    }

    /**
     * Memastikan current-state benar-benar berada
     * pada tahap submitted yang konsisten.
     */
    private function validateSubmittedState(
        RekamMedisBlockchain $rekamMedis,
        string $lockToken
    ): void {
        if (
            $rekamMedis->status_finalisasi
            !== 'submitted'
        ) {
            throw new RuntimeException(
                match (
                    $rekamMedis
                        ->status_finalisasi
                ) {
                    'idle' =>
                        'Finalisasi Rekam Medis belum dimulai.',

                    'processing' =>
                        'Transaksi finalisasi belum tercatat sebagai submitted.',

                    'finalized' =>
                        'Rekam Medis sudah difinalisasi.',

                    default =>
                        'Status finalisasi Rekam Medis tidak valid.',
                }
            );
        }

        if (
            $rekamMedis->locked_at === null
            ||
            $rekamMedis->lock_token === null
        ) {
            throw new RuntimeException(
                'Lock finalisasi Rekam Medis tidak tersedia.'
            );
        }

        if (
            !hash_equals(
                (string) $rekamMedis
                    ->lock_token,
                $lockToken
            )
        ) {
            throw new RuntimeException(
                'Lock token finalisasi Rekam Medis tidak sesuai.'
            );
        }

        if (
            empty(
                $rekamMedis->tx_hash
            )
            ||
            $rekamMedis
                ->tx_submitted_at === null
        ) {
            throw new RuntimeException(
                'Transaction hash finalisasi belum tersedia.'
            );
        }

        if (
            !preg_match(
                '/^0x[a-fA-F0-9]{64}$/',
                (string) $rekamMedis
                    ->tx_hash
            )
        ) {
            throw new RuntimeException(
                'Transaction hash finalisasi tidak valid.'
            );
        }

        if (
            empty(
                $rekamMedis->wallet_karu
            )
        ) {
            throw new RuntimeException(
                'Wallet Kepala Ruangan pada transaksi finalisasi belum tersedia.'
            );
        }

        if (
            $rekamMedis
                ->finalized_by_karu !== null
            ||
            $rekamMedis
                ->finalized_at !== null
        ) {
            throw new RuntimeException(
                'Data finalized tidak konsisten dengan status submitted.'
            );
        }
    }

    /**
     * Validasi kondisi klinis yang harus tetap berlaku
     * selama proses finalisasi.
     */
    private function validateClinicalState(
        Pendaftaran $pendaftaran,
        RekamMedisBlockchain $rekamMedis,
        $cppts,
        ?ResumeMedis $resume
    ): void {
        if (
            $pendaftaran->status_perawatan
            !== 'Selesai'
        ) {
            throw new RuntimeException(
                'Perawatan pasien belum selesai.'
            );
        }

        if (!$resume) {
            throw new RuntimeException(
                'Resume Medis aktif belum tersedia.'
            );
        }

        if ($cppts->isEmpty()) {
            throw new RuntimeException(
                'CPPT aktif belum tersedia.'
            );
        }

        $cpptBelumTerverifikasi =
            $cppts->first(
                function ($cppt) {
                    return
                        $cppt->verified_by_dpjp
                            === null
                        ||
                        $cppt->verified_at_dpjp
                            === null;
                }
            );

        if ($cpptBelumTerverifikasi) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum diverifikasi oleh DPJP.'
            );
        }

        if (
            $rekamMedis->verified_by_dpjp
                === null
            ||
            $rekamMedis->verified_at_dpjp
                === null
        ) {
            throw new RuntimeException(
                'Rekam Medis belum diverifikasi secara keseluruhan oleh DPJP.'
            );
        }

        $riwayatAktif =
            $pendaftaran
                ->riwayatVerifikasiRekamMedis()
                ->whereNull(
                    'invalidated_at'
                )
                ->latest(
                    'id_riwayat_verifikasi'
                )
                ->first();

        if (!$riwayatAktif) {
            throw new RuntimeException(
                'Riwayat verifikasi Rekam Medis oleh DPJP yang masih berlaku tidak ditemukan.'
            );
        }

        if (
            (int) $riwayatAktif
                ->verified_by_dpjp
            !==
            (int) $rekamMedis
                ->verified_by_dpjp
        ) {
            throw new RuntimeException(
                'Verifikator DPJP pada current-state tidak sesuai dengan riwayat verifikasi.'
            );
        }

        if (
            !$riwayatAktif
                ->verified_at_dpjp
                ?->equalTo(
                    $rekamMedis
                        ->verified_at_dpjp
                )
        ) {
            throw new RuntimeException(
                'Waktu verifikasi DPJP pada current-state tidak sesuai dengan riwayat verifikasi.'
            );
        }
    }

    /**
     * Validasi readiness sebelum finalisasi dimulai.
     */
    private function validateReadiness(
        Pendaftaran $pendaftaran,
        RekamMedisBlockchain $rekamMedis,
        $cppts,
        ?ResumeMedis $resume
    ): void {
        $this->validateClinicalState(
            $pendaftaran,
            $rekamMedis,
            $cppts,
            $resume
        );

        if (
            $rekamMedis->status_finalisasi
            !== 'idle'
        ) {
            throw new RuntimeException(
                match (
                    $rekamMedis
                        ->status_finalisasi
                ) {
                    'processing' =>
                        'Rekam Medis sedang diproses untuk finalisasi blockchain.',

                    'submitted' =>
                        'Transaksi finalisasi Rekam Medis telah dikirim dan sedang menunggu penyelesaian.',

                    'finalized' =>
                        'Rekam Medis sudah difinalisasi.',

                    default =>
                        'Status finalisasi Rekam Medis tidak valid.',
                }
            );
        }

        if (
            $rekamMedis->locked_at !== null
            ||
            $rekamMedis->lock_token !== null
        ) {
            throw new RuntimeException(
                'Rekam Medis memiliki lock finalisasi yang tidak konsisten.'
            );
        }

        if (
            $rekamMedis->tx_hash !== null
            ||
            $rekamMedis->tx_submitted_at !== null
            ||
            $rekamMedis->finalized_at !== null
            ||
            $rekamMedis->finalized_by_karu !== null
            ||
            $rekamMedis->wallet_karu !== null
        ) {
            throw new RuntimeException(
                'Data finalisasi Rekam Medis tidak konsisten dengan status idle.'
            );
        }
    }

    /**
     * Membentuk parameter finalisasiRekamMedis()
     * sesuai struktur Smart Contract RekamMedis.
     */
    private function buildSnapshot(
        Pendaftaran $pendaftaran,
        RekamMedisBlockchain $rekamMedis,
        $cppts,
        ResumeMedis $resume
    ): array {
        return [
            'noRegistrasi' =>
                (string) $pendaftaran
                    ->no_registrasi,

            'waktuVerifikasiRekamMedisDpjp' =>
                $rekamMedis
                    ->verified_at_dpjp
                    ->getTimestamp(),

            'cppts' =>
                $cppts
                    ->map(
                        function ($cppt) {
                            return [
                                'cpptKe' =>
                                    (int) $cppt
                                        ->cppt_ke,

                                'versi' =>
                                    (int) $cppt
                                        ->versi,

                                'waktuCatatan' =>
                                    $cppt
                                        ->waktu_catatan
                                        ->getTimestamp(),

                                'subjektif' =>
                                    $this->stringValue(
                                        $cppt->subjektif
                                    ),

                                'objektif' =>
                                    $this->stringValue(
                                        $cppt->objektif
                                    ),

                                'asesmen' =>
                                    $this->stringValue(
                                        $cppt->asesmen
                                    ),

                                'plan' =>
                                    $this->stringValue(
                                        $cppt->plan
                                    ),

                                'instruksi' =>
                                    $this->stringValue(
                                        $cppt->instruksi
                                    ),

                                'waktuVerifikasiDpjp' =>
                                    $cppt
                                        ->verified_at_dpjp
                                        ->getTimestamp(),
                            ];
                        }
                    )
                    ->values()
                    ->all(),

            'resume' => [
                'versi' =>
                    (int) $resume->versi,

                'indikasiDirawat' =>
                    $this->stringValue(
                        $resume->indikasi_dirawat
                    ),

                'diagnosaMasuk' =>
                    $this->stringValue(
                        $resume->diagnosa_masuk
                    ),

                'ringkasanRiwayatPenyakit' =>
                    $this->stringValue(
                        $resume
                            ->ringkasan_riwayat_penyakit
                    ),

                'pemeriksaanFisik' =>
                    $this->stringValue(
                        $resume->pemeriksaan_fisik
                    ),

                'labUsgEkgCtg' =>
                    $this->stringValue(
                        $resume->lab_usg_ekg_ctg
                    ),

                'alergi' =>
                    $this->stringValue(
                        $resume->alergi
                    ),

                'diet' =>
                    $this->stringValue(
                        $resume->diet
                    ),

                'instruksiEdukasi' =>
                    $this->stringValue(
                        $resume->instruksi_edukasi
                    ),

                'terapiSelamaDirawat' =>
                    $this->stringValue(
                        $resume->terapi_selama_dirawat
                    ),

                'caraPulang' =>
                    $this->stringValue(
                        $resume->cara_pulang
                    ),
            ],

            'diagnosis' =>
                $resume
                    ->diagnosis
                    ->sortBy(
                        function ($diagnosis) {
                            return
                                $this->stringValue(
                                    $diagnosis->kode
                                )
                                . "\0"
                                . $this->stringValue(
                                    $diagnosis
                                        ->nama_diagnosis
                                );
                        }
                    )
                    ->map(
                        function ($diagnosis) {
                            return [
                                'kode' =>
                                    $this->stringValue(
                                        $diagnosis->kode
                                    ),

                                'nama' =>
                                    $this->stringValue(
                                        $diagnosis
                                            ->nama_diagnosis
                                    ),
                            ];
                        }
                    )
                    ->values()
                    ->all(),

            'tindakan' =>
                $resume
                    ->tindakan
                    ->sortBy(
                        function ($tindakan) {
                            return
                                $this->stringValue(
                                    $tindakan->kode
                                )
                                . "\0"
                                . $this->stringValue(
                                    $tindakan
                                        ->nama_tindakan
                                );
                        }
                    )
                    ->map(
                        function ($tindakan) {
                            return [
                                'kode' =>
                                    $this->stringValue(
                                        $tindakan->kode
                                    ),

                                'nama' =>
                                    $this->stringValue(
                                        $tindakan
                                            ->nama_tindakan
                                    ),
                            ];
                        }
                    )
                    ->values()
                    ->all(),
        ];
    }

    /**
     * Memastikan pengguna merupakan Kepala Ruangan.
     */
    private function ensureKepalaRuangan(
        User $karu
    ): void {
        if (
            $karu->getRawRole()
            !== 'Kepala Ruangan'
        ) {
            throw new RuntimeException(
                'Finalisasi Rekam Medis hanya dapat dilakukan oleh Kepala Ruangan.'
            );
        }
    }

    /**
     * Memastikan Kepala Ruangan memiliki wallet aktif.
     */
    private function ensureWalletKaru(
        User $karu
    ): void {
        $wallet = strtolower(
            trim(
                (string) $karu->wallet_address
            )
        );

        if (
            !preg_match(
                '/^0x[a-f0-9]{40}$/',
                $wallet
            )
        ) {
            throw new RuntimeException(
                'Wallet Kepala Ruangan belum tersedia atau tidak valid.'
            );
        }
    }

    /**
     * Nilai klinis dipertahankan apa adanya
     * agar snapshot blockchain identik dengan database.
     */
    private function stringValue(
        mixed $value
    ): string {
        return $value === null
            ? ''
            : (string) $value;
    }
}