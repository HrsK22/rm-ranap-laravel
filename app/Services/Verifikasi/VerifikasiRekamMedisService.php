<?php

namespace App\Services\Verifikasi;

use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use App\Models\RiwayatVerifikasiRekamMedis;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VerifikasiRekamMedisService
{
    /**
     * Mengambil daftar pasien untuk halaman verifikasi
     * Kepala Ruangan dan Kepala Rekam Medis.
     */
    public function getPaginatedList(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
            'pasien',
            'dpjp',
            'rekamMedisBlockchain',
            'resumeMedis',
        ])
            ->where(
                'status_perawatan',
                'Selesai'
            )
            ->has('resumeMedis')
            ->orderBy(
                'tanggal_keluar',
                'desc'
            );

        if ($search) {
            $query->where(
                function ($q) use ($search) {
                    $q->where(
                        'no_registrasi',
                        'like',
                        "%{$search}%"
                    )
                        ->orWhereHas(
                            'pasien',
                            function ($pq) use ($search) {
                                $pq->where(
                                    'nama_lengkap',
                                    'like',
                                    "%{$search}%"
                                );
                            }
                        );
                }
            );
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menyiapkan snapshot dokumen aktif yang akan
     * dikirim ke smart contract.
     *
     * Karu:
     * validasiKaru(
     *     noRegistrasi,
     *     dokumenCpptAktif,
     *     versiResumeAktif
     * )
     *
     * KRM:
     * validasiKRM(
     *     noRegistrasi,
     *     dokumenCpptAktif,
     *     versiResumeAktif,
     *     txHashVerifikasiKaru
     * )
     */
    public function prepareBlockchain(
        Pendaftaran $pendaftaran,
        string $tahap,
        int $idVerifikator,
        string $walletAddress
    ): array {
        $tahap = strtolower(
            trim($tahap)
        );

        $this->ensureTahapValid(
            $tahap
        );

        $this->ensureVerifierMatchesStage(
            idUser: $idVerifikator,
            tahap: $tahap,
            walletAddress: $walletAddress
        );

        $this->ensureDokumenSiapDiverifikasi(
            $pendaftaran
        );

        $rmb = RekamMedisBlockchain::query()
            ->where(
                'id_pendaftaran',
                $pendaftaran->id_pendaftaran
            )
            ->first();

        $this->ensureTahapBolehDilakukan(
            rmb: $rmb,
            tahap: $tahap
        );

        $snapshot = $this->getDokumenAktifSnapshot(
            $pendaftaran
        );

        return [
            'no_registrasi' =>
                $pendaftaran->no_registrasi,

            /*
             * Array ini nantinya dikirim sebagai:
             *
             * [
             *   { cpptKe: 1, versi: 2 },
             *   { cpptKe: 2, versi: 1 }
             * ]
             */
            'dokumen_cppt_aktif' =>
                $snapshot['cppt'],

            'versi_resume_aktif' =>
                $snapshot['versi_resume'],

            /*
             * Hanya dibutuhkan oleh validasiKRM().
             */
            'tx_hash_verifikasi_karu' =>
                $tahap === 'krm'
                    ? $rmb?->tx_hash_karu
                    : null,
        ];
    }

    /**
     * Menyimpan hasil transaksi blockchain ke:
     *
     * 1. rekam_medis_blockchains
     *    → current state
     *
     * 2. riwayat_verifikasi_rekam_medis
     *    → histori transaksi Karu/KRM
     */
    public function storeBlockchainData(
        VerifikasiRekamMedisDTO $dto
    ): RekamMedisBlockchain {
        return DB::transaction(
            function () use ($dto) {
                $pendaftaran =
                    Pendaftaran::query()
                        ->where(
                            'id_pendaftaran',
                            $dto->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $tahap =
                    strtolower(
                        trim(
                            $dto->tahap_verifikasi
                        )
                    );

                $this->ensureTahapValid(
                    $tahap
                );

                $this->ensureVerifierMatchesStage(
                    idUser:
                        $dto->verified_by,

                    tahap:
                        $tahap,

                    walletAddress:
                        $dto->wallet_address
                );

                /*
                 * Walaupun transaksi blockchain sudah
                 * berhasil, MySQL tetap dicek agar current
                 * state yang disimpan masih konsisten.
                 */
                $this->ensureDokumenSiapDiverifikasi(
                    $pendaftaran
                );

                $rmb =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $dto->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                $this->ensureTahapBolehDilakukan(
                    rmb:
                        $rmb,

                    tahap:
                        $tahap
                );

                if (!$rmb) {
                    $rmb =
                        new RekamMedisBlockchain();

                    $rmb->id_pendaftaran =
                        $dto->id_pendaftaran;

                    $rmb->status_blockchain =
                        'active';
                }

                $waktuVerifikasi =
                    Carbon::now();

                if ($tahap === 'karu') {
                    $rmb->status_blockchain =
                        'pending_krm';

                    $rmb->wallet_karu =
                        $dto->wallet_address;

                    $rmb->tx_hash_karu =
                        $dto->tx_hash;

                    $rmb->verified_at_karu =
                        $waktuVerifikasi;
                }

                if ($tahap === 'krm') {
                    $rmb->status_blockchain =
                        'finalized';

                    $rmb->wallet_krm =
                        $dto->wallet_address;

                    $rmb->tx_hash_krm =
                        $dto->tx_hash;

                    $rmb->verified_at_krm =
                        $waktuVerifikasi;
                }

                $rmb->save();

                /*
                 * Current-state boleh berubah ketika ada
                 * koreksi, tetapi histori ini tidak dihapus.
                 */
                RiwayatVerifikasiRekamMedis::create([
                    'id_pendaftaran' =>
                        $dto->id_pendaftaran,

                    'tahap_verifikasi' =>
                        $tahap,

                    'verified_by' =>
                        $dto->verified_by,

                    'wallet_address' =>
                        $dto->wallet_address,

                    'tx_hash' =>
                        $dto->tx_hash,

                    'verified_at' =>
                        $waktuVerifikasi,
                ]);

                return $rmb->refresh();
            }
        );
    }

    /**
     * Mengambil current snapshot CPPT dan Resume
     * dari MySQL.
     */
    private function getDokumenAktifSnapshot(
        Pendaftaran $pendaftaran
    ): array {
        $cpptsAktif =
            $pendaftaran
                ->cppts()
                ->where(
                    'is_active',
                    true
                )
                ->orderBy(
                    'cppt_ke'
                )
                ->get();

        $resumeAktif =
            $pendaftaran
                ->resumeMedis()
                ->first();

        if (!$resumeAktif) {
            throw new RuntimeException(
                'Resume Medis aktif tidak ditemukan.'
            );
        }

        return [
            'cppt' =>
                $cpptsAktif
                    ->map(
                        fn ($cppt) => [
                            'cppt_ke' =>
                                (int) $cppt->cppt_ke,

                            'versi' =>
                                (int) $cppt->versi,
                        ]
                    )
                    ->values()
                    ->all(),

            'versi_resume' =>
                (int) $resumeAktif->versi,
        ];
    }

    /**
     * Memastikan dokumen current-state memang siap
     * untuk diverifikasi Karu/KRM.
     */
    private function ensureDokumenSiapDiverifikasi(
        Pendaftaran $pendaftaran
    ): void {
        if (
            $pendaftaran->status_perawatan
            !== 'Selesai'
        ) {
            throw new RuntimeException(
                'Rekam medis belum dapat diverifikasi karena proses rawat inap belum selesai.'
            );
        }

        $resumeAktif =
            $pendaftaran
                ->resumeMedis()
                ->first();

        if (!$resumeAktif) {
            throw new RuntimeException(
                'Resume Medis aktif belum tersedia.'
            );
        }

        if (empty($resumeAktif->tx_hash)) {
            throw new RuntimeException(
                'Resume Medis aktif belum tercatat di blockchain.'
            );
        }

        if (
            empty(
                $resumeAktif
                    ->verified_by_dpjp
            )
            || empty(
                $resumeAktif
                    ->verified_at_dpjp
            )
            || empty(
                $resumeAktif
                    ->wallet_address_dpjp
            )
        ) {
            throw new RuntimeException(
                'Resume Medis aktif belum disahkan oleh DPJP.'
            );
        }

        $cpptsAktif =
            $pendaftaran
                ->cppts()
                ->where(
                    'is_active',
                    true
                );

        if (!$cpptsAktif->exists()) {
            throw new RuntimeException(
                'CPPT aktif tidak ditemukan.'
            );
        }

        if (
            (clone $cpptsAktif)
                ->whereNull(
                    'tx_hash'
                )
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum tercatat di blockchain.'
            );
        }

        if (
            (clone $cpptsAktif)
                ->where(function ($query) {
                    $query
                        ->where(
                            'is_verified_dpjp',
                            false
                        )
                        ->orWhereNull(
                            'verified_by'
                        )
                        ->orWhereNull(
                            'verified_at'
                        )
                        ->orWhereNull(
                            'wallet_address_dpjp'
                        )
                        ->orWhereNull(
                            'tx_hash_verif_dpjp'
                        );
                })
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum diverifikasi DPJP.'
            );
        }
    }

    /**
     * Mengecek current-state sebelum transaksi Karu/KRM.
     */
    private function ensureTahapBolehDilakukan(
        ?RekamMedisBlockchain $rmb,
        string $tahap
    ): void {
        if ($tahap === 'karu') {
            if (
                $rmb
                && $rmb->status_blockchain
                    === 'finalized'
            ) {
                throw new RuntimeException(
                    'Rekam medis sudah difinalisasi oleh Kepala Rekam Medis.'
                );
            }

            if (
                $rmb
                && $rmb->status_blockchain
                    === 'pending_krm'
            ) {
                throw new RuntimeException(
                    'Rekam medis sudah divalidasi Kepala Ruangan dan sedang menunggu verifikasi Kepala Rekam Medis.'
                );
            }

            if (
                $rmb
                && !empty(
                    $rmb->tx_hash_karu
                )
            ) {
                throw new RuntimeException(
                    'Validasi Kepala Ruangan sudah tercatat pada current state.'
                );
            }

            return;
        }

        /*
         * KRM hanya boleh bekerja setelah Karu.
         */
        if (!$rmb) {
            throw new RuntimeException(
                'Dokumen belum divalidasi oleh Kepala Ruangan.'
            );
        }

        if (
            $rmb->status_blockchain
            === 'finalized'
        ) {
            throw new RuntimeException(
                'Finalisasi Kepala Rekam Medis sudah pernah dilakukan.'
            );
        }

        if (
            $rmb->status_blockchain
            !== 'pending_krm'
        ) {
            throw new RuntimeException(
                'Dokumen belum berada pada tahap verifikasi Kepala Rekam Medis.'
            );
        }

        if (empty($rmb->tx_hash_karu)) {
            throw new RuntimeException(
                'Transaction hash verifikasi Kepala Ruangan tidak ditemukan.'
            );
        }
    }

    private function ensureTahapValid(
        string $tahap
    ): void {
        if (
            !in_array(
                $tahap,
                ['karu', 'krm'],
                true
            )
        ) {
            throw new RuntimeException(
                'Tahap verifikasi tidak valid.'
            );
        }
    }

    /**
     * Memastikan role Laravel dan wallet MetaMask
     * sesuai dengan tahap verifikasi.
     */
    private function ensureVerifierMatchesStage(
        int $idUser,
        string $tahap,
        string $walletAddress
    ): void {
        $user = User::findOrFail(
            $idUser
        );

        $roleDiharapkan =
            $tahap === 'karu'
                ? 'Kepala Ruangan'
                : 'Kepala Rekam Medis';

        if (
            $user->getRawRole()
            !== $roleDiharapkan
        ) {
            throw new RuntimeException(
                'Role pengguna tidak sesuai dengan tahap verifikasi.'
            );
        }

        if (empty($walletAddress)) {
            throw new RuntimeException(
                'Wallet address wajib dikirim.'
            );
        }

        if (empty($user->wallet_address)) {
            throw new RuntimeException(
                'User belum memiliki wallet address terdaftar.'
            );
        }

        if (
            strtolower($walletAddress)
            !== strtolower(
                $user->wallet_address
            )
        ) {
            throw new RuntimeException(
                'Wallet address tidak sesuai dengan akun pengguna.'
            );
        }
    }
}