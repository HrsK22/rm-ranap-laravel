<?php

namespace App\Services\ResumeMedis;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Diagnosis;
use App\Models\Kasur;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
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
            ->where(
                'id_dpjp',
                $idDpjp
            )
            ->whereIn(
                'status_perawatan',
                [
                    'Dirawat',
                    'Selesai',
                ]
            )
            ->where(function ($query) {
                $query
                    ->where(function ($q) {
                        $q
                            ->where(
                                'status_perawatan',
                                'Dirawat'
                            )
                            ->whereDoesntHave(
                                'resumeMedis'
                            );
                    })
                    ->orWhere(function ($q) {
                        $q
                            ->where(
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
                    $q
                        ->where(
                            'no_registrasi',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'pasien',
                            function ($pq) use ($search) {
                                $pq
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

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menyiapkan data halaman pembuatan Resume Medis.
     */
    public function getCreateData(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): array {
        $this->ensureCanCreateResume(
            pendaftaran:
                $pendaftaran,

            idDpjp:
                $idDpjp
        );

        $pendaftaran->load([
            'pasien',
            'kasur.ruangan',
            'rekamMedisBlockchain',

            'cppts.pembuat',
            'cppts.verifikator',
            'cppts.cpptAsal',
        ]);

        return [
            'pendaftaran' =>
                $pendaftaran,

            'diagnoses' =>
                Diagnosis::orderBy(
                    'kode'
                )->get(),

            'tindakans' =>
                Tindakan::orderBy(
                    'kode'
                )->get(),
        ];
    }

    /**
     * Menyimpan Resume Medis V1 ke MySQL.
     *
     * Setelah Resume berhasil disimpan:
     * - proses rawat inap dinyatakan selesai;
     * - tanggal keluar diisi;
     * - kasur dibebaskan.
     */
    public function create(
        ResumeMedisDTO $dto
    ): ResumeMedis {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi Resume Medis harus menggunakan KoreksiResumeMedisService.'
            );
        }

        return DB::transaction(
            function () use ($dto) {
                /*
                 * Lock pendaftaran agar tidak terjadi
                 * pembuatan dua Resume V1 secara bersamaan.
                 */
                $pendaftaran =
                    Pendaftaran::query()
                        ->where(
                            'id_pendaftaran',
                            $dto->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $this->ensureCanCreateResume(
                    pendaftaran:
                        $pendaftaran,

                    idDpjp:
                        $dto->id_dpjp
                );

                $resume =
                    ResumeMedis::create([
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
                    ]);

                /*
                 * Diagnosis dan tindakan disimpan
                 * pada pivot Resume versi ini.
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
                 * Pembuatan Resume menandai bahwa
                 * proses rawat inap telah selesai.
                 */
                $now = Carbon::now();

                $pendaftaran->update([
                    'status_perawatan' =>
                        'Selesai',

                    'tanggal_keluar' =>
                        $now,
                ]);

                /*
                 * Kasur kembali tersedia setelah
                 * pasien selesai menjalani rawat inap.
                 */
                if ($pendaftaran->id_kasur) {
                    Kasur::where(
                        'id_kasur',
                        $pendaftaran->id_kasur
                    )->update([
                        'status' =>
                            'Tersedia',
                    ]);
                }

                return $resume->load([
                    'diagnosis',
                    'tindakan',
                ]);
            }
        );
    }

    /**
     * Memastikan Resume Medis V1 dapat dibuat.
     */
    private function ensureCanCreateResume(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): void {
        /*
         * Resume hanya dapat dikelola oleh DPJP
         * yang menangani pendaftaran tersebut.
         */
        if (
            (int) $pendaftaran->id_dpjp
            !== $idDpjp
        ) {
            throw new RuntimeException(
                'Akses ditolak. Anda bukan DPJP untuk pasien ini.'
            );
        }

        /*
         * Resume dibuat ketika pasien masih berstatus
         * Dirawat. Penyimpanan Resume kemudian
         * menyelesaikan proses rawat inap.
         */
        if (
            $pendaftaran->status_perawatan
            !== 'Dirawat'
        ) {
            throw new RuntimeException(
                'Resume Medis hanya dapat dibuat untuk pasien yang masih dirawat.'
            );
        }

        /*
         * Resume tidak boleh dibuat apabila rekam medis
         * sudah memasuki proses verifikasi keseluruhan
         * atau finalisasi.
         */
        $this->ensureRekamMedisBelumDikunci(
            $pendaftaran->id_pendaftaran
        );

        /*
         * Satu pendaftaran hanya memiliki satu
         * Resume aktif awal.
         */
        if (
            $pendaftaran
                ->resumeMedis()
                ->exists()
        ) {
            throw new RuntimeException(
                'Resume Medis untuk pasien ini sudah dibuat.'
            );
        }

        /*
         * Pasien minimal harus mempunyai satu
         * CPPT aktif.
         */
        if (
            !$this
                ->activeCpptQuery(
                    $pendaftaran
                )
                ->exists()
        ) {
            throw new RuntimeException(
                'Resume Medis belum dapat dibuat karena pasien belum memiliki CPPT aktif.'
            );
        }

        /*
         * Seluruh CPPT aktif harus sudah diverifikasi
         * secara individual oleh DPJP.
         */
        if (
            $this
                ->activeCpptQuery(
                    $pendaftaran
                )
                ->where(
                    function ($query) {
                        $query
                            ->whereNull(
                                'verified_by_dpjp'
                            )
                            ->orWhereNull(
                                'verified_at_dpjp'
                            );
                    }
                )
                ->exists()
        ) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum diverifikasi DPJP.'
            );
        }
    }

    /**
     * Query CPPT versi aktif untuk pendaftaran.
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

    /**
     * Memastikan rekam medis belum memasuki
     * verifikasi keseluruhan atau finalisasi.
     */
    private function ensureRekamMedisBelumDikunci(
        int $idPendaftaran
    ): void {
        $rekamMedis =
            DB::table(
                'rekam_medis_blockchains'
            )
                ->where(
                    'id_pendaftaran',
                    $idPendaftaran
                )
                ->first([
                    'status_finalisasi',
                    'locked_at',
                    'verified_by_dpjp',
                    'verified_at_dpjp',
                ]);

        if (!$rekamMedis) {
            return;
        }

        if (
            $rekamMedis->status_finalisasi
            !== 'idle'
            || $rekamMedis->locked_at !== null
        ) {
            throw new RuntimeException(
                'Resume Medis tidak dapat dibuat karena rekam medis sedang atau sudah difinalisasi.'
            );
        }

        if (
            $rekamMedis->verified_by_dpjp !== null
            || $rekamMedis->verified_at_dpjp !== null
        ) {
            throw new RuntimeException(
                'Resume Medis tidak dapat dibuat karena rekam medis sudah diverifikasi oleh DPJP.'
            );
        }
    }
}