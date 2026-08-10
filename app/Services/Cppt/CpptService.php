<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CpptService
{
    public function getActivePatients(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
                'pasien',
                'kasur.ruangan',
                'dpjp',
                'resumeMedis',
                'rekamMedisBlockchain',
            ])
            ->whereIn(
                'status_perawatan',
                ['Dirawat', 'Selesai']
            )
            ->where(function ($query) {
                $query
                    ->where(
                        'status_perawatan',
                        'Dirawat'
                    )
                    ->orWhere(function ($q) {
                        $q->where(
                                'status_perawatan',
                                'Selesai'
                            )
                            ->whereHas('cppts');
                    });
            })
            ->where(function ($query) {
                $query
                    ->whereDoesntHave(
                        'rekamMedisBlockchain'
                    )
                    ->orWhereHas(
                        'rekamMedisBlockchain',
                        function ($q) {
                            $q->whereIn(
                                'status_blockchain',
                                [
                                    'active',
                                    'pending_krm',
                                    'finalized',
                                ]
                            );
                        }
                    );
            })
            ->orderByRaw(
                "FIELD(status_perawatan, 'Dirawat', 'Selesai')"
            )
            ->orderBy(
                'tanggal_masuk',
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

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getPatientsForDpjp(
        int $idDpjp,
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
                'pasien',
                'kasur.ruangan',
            ])
            ->where(
                'id_dpjp',
                $idDpjp
            )
            ->where(
                'status_perawatan',
                'Dirawat'
            )
            ->orderBy(
                'tanggal_masuk',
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

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getHistoryByPendaftaran(
        int $idPendaftaran
    ): Collection {
        return Cppt::with([
                'pembuat',
                'verifikator',
                'cpptAsal',
                'koreksi',
            ])
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->orderBy(
                'cppt_ke'
            )
            ->orderBy(
                'versi'
            )
            ->get();
    }

    public function getCreateData(
        Pendaftaran $pendaftaran
    ): array {
        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'resumeMedis',
        ]);

        $this->ensureCanCreateCppt(
            $pendaftaran
        );

        return [
            'pendaftaran' => $pendaftaran,
        ];
    }

    /**
     * Menyiapkan data yang akan dikirim ke
     * smart contract melalui catatCPPT().
     */
    public function prepareBlockchain(
        CpptDTO $dto,
        string $walletAddressPerawat
    ): array {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi CPPT harus menggunakan KoreksiCpptService.'
            );
        }

        $pendaftaran = Pendaftaran::with([
            'resumeMedis',
        ])->findOrFail(
            $dto->id_pendaftaran
        );

        $this->ensureCanCreateCppt(
            $pendaftaran
        );

        $this->ensureWalletMatchesUser(
            idUser: $dto->id_user,
            walletAddress: $walletAddressPerawat
        );

        $cpptKe = $this->getNextCpptKe(
            $pendaftaran->id_pendaftaran
        );

        return [
            'no_registrasi' =>
                $pendaftaran->no_registrasi,

            'cppt_ke' =>
                $cpptKe,

            'versi' =>
                1,

            'waktu_catatan' =>
                $dto->waktu_catatan,

            'subjektif' =>
                $dto->subjektif ?? '',

            'objektif' =>
                $dto->objektif ?? '',

            'asesmen' =>
                $dto->asesmen ?? '',

            'plan' =>
                $dto->plan ?? '',

            'instruksi' =>
                $dto->instruksi ?? '',
        ];
    }

    /**
     * Menyimpan CPPT ke MySQL setelah transaksi
     * catatCPPT() berhasil.
     */
    public function createAfterBlockchain(
        CpptDTO $dto,
        string $walletAddressPerawat,
        string $txHash
    ): Cppt {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi CPPT harus menggunakan KoreksiCpptService.'
            );
        }

        if (trim($txHash) === '') {
            throw new RuntimeException(
                'Transaction hash wajib tersedia sebelum CPPT disimpan.'
            );
        }

        $this->ensureWalletMatchesUser(
            idUser: $dto->id_user,
            walletAddress: $walletAddressPerawat
        );

        return DB::transaction(
            function () use (
                $dto,
                $walletAddressPerawat,
                $txHash
            ) {
                /*
                 * Lock pendaftaran untuk menghindari dua
                 * proses penyimpanan CPPT berjalan bersamaan.
                 */
                $pendaftaran = Pendaftaran::query()
                    ->where(
                        'id_pendaftaran',
                        $dto->id_pendaftaran
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureCanCreateCppt(
                    $pendaftaran
                );

                $cpptKe = $this->getNextCpptKe(
                    $pendaftaran->id_pendaftaran
                );

                return Cppt::create([
                    'id_pendaftaran' =>
                        $dto->id_pendaftaran,

                    'id_user' =>
                        $dto->id_user,

                    'cppt_ke' =>
                        $cpptKe,

                    'versi' =>
                        1,

                    'is_active' =>
                        true,

                    'waktu_catatan' =>
                        $dto->waktu_catatan,

                    'subjektif' =>
                        $dto->subjektif,

                    'objektif' =>
                        $dto->objektif,

                    'asesmen' =>
                        $dto->asesmen,

                    'plan' =>
                        $dto->plan,

                    'instruksi' =>
                        $dto->instruksi,

                    'is_koreksi' =>
                        false,

                    'cppt_id_asal' =>
                        null,

                    'tx_hash' =>
                        $txHash,

                    'wallet_address_perawat' =>
                        $walletAddressPerawat,

                    'verified_by' =>
                        null,

                    'verified_at' =>
                        null,

                    'is_verified_dpjp' =>
                        false,

                    'wallet_address_dpjp' =>
                        null,

                    'tx_hash_verif_dpjp' =>
                        null,
                ]);
            }
        );
    }

    public function getDpjpCpptDetail(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): array {
        $this->ensureDpjpCanAccessPendaftaran(
            $pendaftaran,
            $idDpjp
        );

        $pendaftaran->load([
            'pasien',
            'kasur.ruangan',
        ]);

        $cppts = $this->getHistoryByPendaftaran(
            $pendaftaran->id_pendaftaran
        );

        return [
            'pendaftaran' =>
                $pendaftaran,

            'cppts' =>
                $cppts,
        ];
    }

    public function verifyByDpjpBlockchain(
        Pendaftaran $pendaftaran,
        Cppt $cppt,
        int $idDpjp,
        string $walletAddressDpjp,
        string $txHashVerifDpjp
    ): Cppt {
        $this->ensureDpjpCanAccessPendaftaran(
            $pendaftaran,
            $idDpjp
        );

        $this->ensureBlockchainStatusActiveOrEmpty(
            idPendaftaran:
                $pendaftaran->id_pendaftaran,

            message:
                'CPPT tidak dapat diverifikasi karena dokumen sudah divalidasi atau dikunci.'
        );

        if (
            (int) $cppt->id_pendaftaran
            !== (int) $pendaftaran->id_pendaftaran
        ) {
            throw new RuntimeException(
                'Data CPPT tidak sesuai dengan pendaftaran.'
            );
        }

        if (!$cppt->isAktif()) {
            throw new RuntimeException(
                'Versi CPPT ini sudah tidak aktif.'
            );
        }

        if (empty($cppt->tx_hash)) {
            throw new RuntimeException(
                'CPPT belum tercatat di blockchain oleh Perawat.'
            );
        }

        if (
            $cppt->is_verified_dpjp
            || $cppt->verified_by !== null
        ) {
            throw new RuntimeException(
                'Catatan CPPT sudah diverifikasi sebelumnya.'
            );
        }

        $this->ensureWalletMatchesUser(
            idUser: $idDpjp,
            walletAddress: $walletAddressDpjp
        );

        if (
            !empty($cppt->wallet_address_perawat)
            && strtolower(
                $cppt->wallet_address_perawat
            ) === strtolower(
                $walletAddressDpjp
            )
        ) {
            throw new RuntimeException(
                'Perawat pembuat CPPT tidak boleh memverifikasi CPPT sendiri.'
            );
        }

        $cppt->update([
            'verified_by' =>
                $idDpjp,

            'verified_at' =>
                Carbon::now(),

            'is_verified_dpjp' =>
                true,

            'wallet_address_dpjp' =>
                $walletAddressDpjp,

            'tx_hash_verif_dpjp' =>
                $txHashVerifDpjp,
        ]);

        return $cppt->refresh();
    }

    private function getNextCpptKe(
        int $idPendaftaran
    ): int {
        $cpptKeTerakhir = Cppt::query()
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->max('cppt_ke');

        return ((int) $cpptKeTerakhir) + 1;
    }

    private function ensureCanCreateCppt(
        Pendaftaran $pendaftaran
    ): void {
        $this->ensureBlockchainStatusActiveOrEmpty(
            idPendaftaran:
                $pendaftaran->id_pendaftaran,

            message:
                'CPPT tidak dapat ditambahkan karena dokumen sudah divalidasi atau dikunci.'
        );

        if (
            $pendaftaran
                ->resumeMedis()
                ->exists()
        ) {
            throw new RuntimeException(
                'CPPT tidak dapat ditambahkan karena Resume Medis sudah dibuat.'
            );
        }
    }

    private function ensureBlockchainStatusActiveOrEmpty(
        int $idPendaftaran,
        string $message
    ): void {
        $statusBlockchain = DB::table(
            'rekam_medis_blockchains'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->whereNull(
                'deleted_at'
            )
            ->value(
                'status_blockchain'
            );

        if (
            $statusBlockchain !== null
            && $statusBlockchain !== 'active'
        ) {
            throw new RuntimeException(
                $message
            );
        }
    }

    private function ensureWalletMatchesUser(
        int $idUser,
        ?string $walletAddress
    ): void {
        $user = User::findOrFail(
            $idUser
        );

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

    private function ensureDpjpCanAccessPendaftaran(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): void {
        if (
            (int) $pendaftaran->id_dpjp
            !== $idDpjp
        ) {
            throw new RuntimeException(
                'Akses ditolak. Anda bukan DPJP untuk pasien ini.'
            );
        }
    }
}