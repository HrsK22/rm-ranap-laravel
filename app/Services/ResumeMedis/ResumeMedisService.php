<?php

namespace App\Services\ResumeMedis;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Diagnosis;
use App\Models\Kasur;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResumeMedisService
{
    /**
     * Mengambil daftar pasien DPJP untuk pengelolaan
     * Resume Medis.
     *
     * Data yang ditampilkan:
     * - pasien Dirawat yang belum memiliki Resume Medis;
     * - pasien Selesai yang sudah memiliki Resume Medis.
     */
    public function getPatientsForResume(
        int $idDpjp,
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pendaftaran::with([
            'pasien',
            'kasur.ruangan',
            'rekamMedisBlockchain',

            'cppts',
            'cppts.pembuat',
            'cppts.verifikator',

            'resumeMedis',
            'resumeMedis.resumeAsal',
            'resumeMedisRiwayat',
        ])
            ->where('id_dpjp', $idDpjp)
            ->whereIn(
                'status_perawatan',
                ['Dirawat', 'Selesai']
            )
            ->where(function ($query) {
                $query
                    ->where(function ($q) {
                        $q->where(
                            'status_perawatan',
                            'Dirawat'
                        )
                            ->whereDoesntHave(
                                'resumeMedis'
                            );
                    })
                    ->orWhere(function ($q) {
                        $q->where(
                            'status_perawatan',
                            'Selesai'
                        )
                            ->whereHas(
                                'resumeMedis'
                            );
                    });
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

    /**
     * Menyiapkan data halaman create Resume Medis.
     */
    public function getCreateData(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): array {
        $this->ensureCanCreateResume(
            $pendaftaran,
            $idDpjp
        );

        $pendaftaran->load([
            'pasien',
            'kasur.ruangan',
            'cppts.pembuat',
            'cppts.verifikator',
            'cppts.cpptAsal',
        ]);

        return [
            'pendaftaran' =>
                $pendaftaran,

            'diagnoses' =>
                Diagnosis::orderBy('kode')->get(),

            'tindakans' =>
                Tindakan::orderBy('kode')->get(),
        ];
    }

    /**
     * Menyiapkan full snapshot Resume Medis
     * untuk transaksi submitResume().
     */
    public function prepareBlockchain(
        ResumeMedisDTO $dto,
        string $walletAddressDpjp
    ): array {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi Resume Medis harus menggunakan KoreksiResumeMedisService.'
            );
        }

        $pendaftaran = Pendaftaran::with([
            'cppts',
            'resumeMedis',
        ])->findOrFail(
            $dto->id_pendaftaran
        );

        $this->ensureCanCreateResume(
            $pendaftaran,
            $dto->verified_by_dpjp
        );

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->verified_by_dpjp,

            walletAddress:
                $walletAddressDpjp
        );

        return [
            'no_registrasi' =>
                $pendaftaran->no_registrasi,

            'versi' =>
                1,

            'indikasi_dirawat' =>
                $dto->indikasi_dirawat ?? '',

            'diagnosa_masuk' =>
                $dto->diagnosa_masuk ?? '',

            'ringkasan_riwayat_penyakit' =>
                $dto->ringkasan_riwayat_penyakit ?? '',

            'pemeriksaan_fisik' =>
                $dto->pemeriksaan_fisik ?? '',

            'lab_usg_ekg_ctg' =>
                $dto->lab_usg_ekg_ctg ?? '',

            'alergi' =>
                $dto->alergi ?? '',

            'diet' =>
                $dto->diet ?? '',

            'instruksi_edukasi' =>
                $dto->instruksi_edukasi ?? '',

            'terapi_selama_dirawat' =>
                $dto->terapi_selama_dirawat ?? '',

            'cara_pulang' =>
                $dto->cara_pulang ?? '',

            /*
             * Blockchain menerima string[] yang mudah
             * dibaca, bukan ID database MySQL.
             */
            'diagnosis' =>
                $this->buildDiagnosisBlockchainData(
                    $dto->diagnosis_ids
                ),

            'tindakan' =>
                $this->buildTindakanBlockchainData(
                    $dto->tindakan_ids
                ),
        ];
    }

    /**
     * Menyimpan Resume Medis setelah transaksi
     * submitResume() berhasil.
     */
    public function createAfterBlockchain(
        ResumeMedisDTO $dto,
        string $walletAddressDpjp,
        string $txHash
    ): ResumeMedis {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi Resume Medis harus menggunakan KoreksiResumeMedisService.'
            );
        }

        if (trim($txHash) === '') {
            throw new RuntimeException(
                'Transaction hash wajib tersedia sebelum Resume Medis disimpan.'
            );
        }

        $this->ensureWalletMatchesUser(
            idUser:
                $dto->verified_by_dpjp,

            walletAddress:
                $walletAddressDpjp
        );

        return DB::transaction(
            function () use (
                $dto,
                $walletAddressDpjp,
                $txHash
            ) {
                /*
                 * Lock pendaftaran agar tidak terjadi
                 * pembuatan dua Resume V1 secara bersamaan.
                 */
                $pendaftaran = Pendaftaran::query()
                    ->where(
                        'id_pendaftaran',
                        $dto->id_pendaftaran
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureCanCreateResume(
                    $pendaftaran,
                    $dto->verified_by_dpjp
                );

                $now = Carbon::now();

                $resume = ResumeMedis::create([
                    'id_pendaftaran' =>
                        $dto->id_pendaftaran,

                    'versi' =>
                        1,

                    'is_active' =>
                        true,

                    'indikasi_dirawat' =>
                        $dto->indikasi_dirawat,

                    'diagnosa_masuk' =>
                        $dto->diagnosa_masuk,

                    'ringkasan_riwayat_penyakit' =>
                        $dto->ringkasan_riwayat_penyakit,

                    'pemeriksaan_fisik' =>
                        $dto->pemeriksaan_fisik,

                    'lab_usg_ekg_ctg' =>
                        $dto->lab_usg_ekg_ctg,

                    'alergi' =>
                        $dto->alergi,

                    'diet' =>
                        $dto->diet,

                    'instruksi_edukasi' =>
                        $dto->instruksi_edukasi,

                    'terapi_selama_dirawat' =>
                        $dto->terapi_selama_dirawat,

                    'cara_pulang' =>
                        $dto->cara_pulang,

                    'is_koreksi' =>
                        false,

                    'resume_id_asal' =>
                        null,

                    /*
                     * submitResume() merupakan pengesahan
                     * Resume oleh DPJP.
                     */
                    'verified_by_dpjp' =>
                        $dto->verified_by_dpjp,

                    'verified_at_dpjp' =>
                        $now,

                    'tx_hash' =>
                        $txHash,

                    'wallet_address_dpjp' =>
                        $walletAddressDpjp,
                ]);

                /*
                 * Pivot tetap menyimpan ID MySQL.
                 */
                $resume
                    ->diagnosis()
                    ->sync(
                        $dto->diagnosis_ids
                    );

                $resume
                    ->tindakan()
                    ->sync(
                        $dto->tindakan_ids
                    );

                /*
                 * Resume berhasil dicatat ke blockchain,
                 * maka proses rawat inap dinyatakan selesai.
                 */
                $pendaftaran->update([
                    'status_perawatan' =>
                        'Selesai',

                    'tanggal_keluar' =>
                        $now,
                ]);

                if ($pendaftaran->id_kasur) {
                    Kasur::where(
                        'id_kasur',
                        $pendaftaran->id_kasur
                    )->update([
                        'status' =>
                            'Tersedia',
                    ]);
                }

                return $resume;
            }
        );
    }

    /**
     * Validasi aturan bisnis sebelum Resume Medis V1 dibuat.
     */
    private function ensureCanCreateResume(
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

        if (
            $pendaftaran->status_perawatan
            !== 'Dirawat'
        ) {
            throw new RuntimeException(
                'Resume Medis hanya dapat dibuat untuk pasien yang masih dirawat.'
            );
        }

        $this->ensureBlockchainStatusActiveOrEmpty(
            idPendaftaran:
                $pendaftaran->id_pendaftaran,

            message:
                'Resume Medis tidak dapat dibuat karena dokumen sudah divalidasi atau dikunci.'
        );

        if (
            $pendaftaran
                ->resumeMedis()
                ->exists()
        ) {
            throw new RuntimeException(
                'Resume Medis untuk pasien ini sudah dibuat.'
            );
        }

        if (
            !$this
                ->activeCpptQuery($pendaftaran)
                ->exists()
        ) {
            throw new RuntimeException(
                'Resume Medis belum dapat dibuat karena pasien belum memiliki CPPT aktif.'
            );
        }

        if (
            $this
                ->activeCpptQuery($pendaftaran)
                ->whereNull('tx_hash')
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum tercatat di blockchain oleh Perawat.'
            );
        }

        if (
            $this
                ->activeCpptQuery($pendaftaran)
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
     * Query versi CPPT yang saat ini aktif.
     */
    private function activeCpptQuery(
        Pendaftaran $pendaftaran
    ) {
        return $pendaftaran
            ->cppts()
            ->where(
                'is_active',
                true
            );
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
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if (
            $statusBlockchain !== null
            && $statusBlockchain !== 'active'
        ) {
            throw new RuntimeException(
                $message
            );
        }
    }

    /**
     * Mengubah diagnosis MySQL menjadi string yang
     * mudah dibaca pada transaction input blockchain.
     */
    private function buildDiagnosisBlockchainData(
        array $diagnosisIds
    ): array {
        return Diagnosis::whereIn(
            'id_diagnosis',
            $diagnosisIds
        )
            ->orderBy('kode')
            ->get()
            ->map(
                fn (Diagnosis $diagnosis) =>
                    trim(
                        $diagnosis->kode .
                        ' - ' .
                        $diagnosis->nama_diagnosis
                    )
            )
            ->values()
            ->all();
    }

    /**
     * Mengubah tindakan MySQL menjadi string yang
     * mudah dibaca pada transaction input blockchain.
     */
    private function buildTindakanBlockchainData(
        array $tindakanIds
    ): array {
        return Tindakan::whereIn(
            'id_tindakan',
            $tindakanIds
        )
            ->orderBy('kode')
            ->get()
            ->map(
                fn (Tindakan $tindakan) =>
                    trim(
                        $tindakan->kode .
                        ' - ' .
                        $tindakan->nama_tindakan
                    )
            )
            ->values()
            ->all();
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
                'Wallet address tidak sesuai dengan akun DPJP.'
            );
        }
    }
}