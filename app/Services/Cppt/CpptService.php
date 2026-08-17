<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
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
                [
                    'Dirawat',
                    'Selesai',
                ]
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
            ->where(function ($query) {
                /*
                * Pasien Dirawat tetap ditampilkan untuk
                * proses verifikasi CPPT normal.
                */
                $query->where(
                    'status_perawatan',
                    'Dirawat'
                )

                /*
                * Pasien Selesai hanya ditampilkan jika
                * terdapat CPPT aktif yang harus
                * diverifikasi ulang setelah koreksi.
                */
                ->orWhere(function ($q) {
                    $q->where(
                        'status_perawatan',
                        'Selesai'
                    )
                    ->whereHas(
                        'cppts',
                        function ($cpptQuery) {
                            $cpptQuery
                                ->where(
                                    'is_active',
                                    true
                                )
                                ->where(
                                    function ($verifikasiQuery) {
                                        $verifikasiQuery
                                            ->whereNull(
                                                'verified_by_dpjp'
                                            )
                                            ->orWhereNull(
                                                'verified_at_dpjp'
                                            );
                                    }
                                );
                        }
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
            'pendaftaran' =>
                $pendaftaran,
        ];
    }

    /**
     * Menyimpan CPPT baru langsung ke MySQL.
     *
     * CPPT operasional belum dikirim ke blockchain.
     * Data final baru akan dicatat ke blockchain
     * pada finalisasi rekam medis oleh Kepala Ruangan.
     */
    public function create(
        CpptDTO $dto
    ): Cppt {
        if ($dto->is_koreksi) {
            throw new RuntimeException(
                'Alur koreksi CPPT harus menggunakan KoreksiCpptService.'
            );
        }

        return DB::transaction(
            function () use ($dto) {
                /*
                 * Lock pendaftaran agar dua proses pembuatan
                 * CPPT tidak mendapatkan nomor CPPT yang sama.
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

                    /*
                     * CPPT baru belum diverifikasi DPJP.
                     */
                    'verified_by_dpjp' =>
                        null,

                    'verified_at_dpjp' =>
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

    public function verifyByDpjp(
        Pendaftaran $pendaftaran,
        Cppt $cppt,
        int $idDpjp
    ): Cppt {
        $this->ensureDpjpCanAccessPendaftaran(
            $pendaftaran,
            $idDpjp
        );

        if (
            (int) $cppt->id_pendaftaran
            !== (int) $pendaftaran->id_pendaftaran
        ) {
            throw new RuntimeException(
                'Data CPPT tidak sesuai dengan pendaftaran.'
            );
        }

        if (
            !in_array(
                $pendaftaran->status_perawatan,
                [
                    'Dirawat',
                    'Selesai',
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'CPPT tidak dapat diverifikasi pada status pendaftaran saat ini.'
            );
        }

        return DB::transaction(
            function () use (
                $pendaftaran,
                $cppt,
                $idDpjp
            ) {
                /*
                * Lock CPPT agar verifikasi yang sama
                * tidak dapat diproses bersamaan.
                */
                $cpptAktif = Cppt::query()
                    ->where(
                        'id_cppt',
                        $cppt->id_cppt
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    (int) $cpptAktif->id_pendaftaran
                    !== (int) $pendaftaran->id_pendaftaran
                ) {
                    throw new RuntimeException(
                        'Data CPPT tidak sesuai dengan pendaftaran.'
                    );
                }

                if (!$cpptAktif->isAktif()) {
                    throw new RuntimeException(
                        'Versi CPPT ini sudah tidak aktif.'
                    );
                }

                if (
                    $cpptAktif->verified_by_dpjp !== null
                    || $cpptAktif->verified_at_dpjp !== null
                ) {
                    throw new RuntimeException(
                        'Catatan CPPT sudah diverifikasi sebelumnya.'
                    );
                }

                /*
                * Cek current state rekam medis.
                * Verifikasi individual CPPT tidak boleh dilakukan
                * ketika finalisasi sedang berjalan atau sudah selesai.
                */
                $rekamMedis = DB::table(
                    'rekam_medis_blockchains'
                )
                    ->where(
                        'id_pendaftaran',
                        $pendaftaran->id_pendaftaran
                    )
                    ->lockForUpdate()
                    ->first();

                if ($rekamMedis) {
                    if (
                        $rekamMedis->status_finalisasi !== 'idle'
                        || $rekamMedis->locked_at !== null
                    ) {
                        throw new RuntimeException(
                            'CPPT tidak dapat diverifikasi karena rekam medis sedang atau sudah difinalisasi.'
                        );
                    }

                    /*
                    * Jika keseluruhan rekam medis sudah diverifikasi
                    * DPJP, tidak boleh ada verifikasi individual baru.
                    */
                    if (
                        $rekamMedis->verified_by_dpjp !== null
                        || $rekamMedis->verified_at_dpjp !== null
                    ) {
                        throw new RuntimeException(
                            'CPPT tidak dapat diverifikasi karena keseluruhan rekam medis sudah diverifikasi oleh DPJP.'
                        );
                    }
                }

                $cpptAktif->update([
                    'verified_by_dpjp' =>
                        $idDpjp,

                    'verified_at_dpjp' =>
                        now(),
                ]);

                return $cpptAktif->refresh();
            }
        );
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
        /*
         * CPPT baru hanya dapat ditambahkan selama pasien
         * masih berada dalam masa perawatan.
         */
        if (
            $pendaftaran->status_perawatan
            !== 'Dirawat'
        ) {
            throw new RuntimeException(
                'CPPT tidak dapat ditambahkan karena perawatan pasien sudah selesai.'
            );
        }

        $this->ensureRekamMedisBelumDikunci(
            idPendaftaran:
                $pendaftaran->id_pendaftaran,

            message:
                'CPPT tidak dapat ditambahkan karena rekam medis sedang atau sudah difinalisasi.'
        );

        /*
         * Resume menandakan tahap pencatatan CPPT telah selesai.
         */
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

    /**
     * Mencegah perubahan data operasional ketika proses
     * finalisasi blockchain sedang berlangsung atau selesai.
     */
    private function ensureRekamMedisBelumDikunci(
        int $idPendaftaran,
        string $message
    ): void {
        $rekamMedis = DB::table(
            'rekam_medis_blockchains'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->first([
                'status_finalisasi',
                'locked_at',
            ]);

        if (!$rekamMedis) {
            return;
        }

        if (
            $rekamMedis->status_finalisasi !== 'idle'
            || $rekamMedis->locked_at !== null
        ) {
            throw new RuntimeException(
                $message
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