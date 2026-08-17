<?php

namespace App\Services\Verifikasi;

use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use App\Models\RiwayatVerifikasiRekamMedis;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VerifikasiRekamMedisDpjpService
{
    /**
     * Mengambil daftar Rekam Medis pasien yang menjadi
     * tanggung jawab DPJP dan proses rawat inapnya
     * telah selesai.
     */
    public function getPaginatedList(
        int $idDpjp,
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $this->ensureUserIsDpjp($idDpjp);

        $query = Pendaftaran::query()
            ->with([
                'pasien',
                'resumeMedis',
                'cpptsAktif',
                'rekamMedisBlockchain.verifikatorDpjp',
            ])
            ->where(
                'id_dpjp',
                $idDpjp
            )
            ->where(
                'status_perawatan',
                'Selesai'
            )
            ->has('resumeMedis')
            ->orderByDesc(
                'tanggal_keluar'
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
                            function ($pasienQuery) use ($search) {
                                $pasienQuery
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
     * Mengambil detail Rekam Medis untuk diperiksa
     * oleh DPJP sebelum verifikasi keseluruhan.
     */
    public function getDetail(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): Pendaftaran {
        $this->ensureUserIsDpjp(
            $idDpjp
        );

        $this->ensureAssignedDpjp(
            $pendaftaran,
            $idDpjp
        );

        if (
            $pendaftaran->status_perawatan
            !== 'Selesai'
        ) {
            throw new RuntimeException(
                'Rekam Medis belum dapat diperiksa karena proses rawat inap belum selesai.'
            );
        }

        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',

            // Seluruh versi CPPT.
            'cppts' => function ($query) {
                $query
                    ->orderBy('cppt_ke')
                    ->orderBy('versi');
            },
            'cppts.pembuat',
            'cppts.verifikator',
            'cppts.cpptAsal',
            'cppts.koreksi',

            // CPPT aktif.
            'cpptsAktif.pembuat',
            'cpptsAktif.verifikator',

            // Resume aktif.
            'resumeMedis.diagnosis',
            'resumeMedis.tindakan',
            'resumeMedis.resumeAsal',
            'resumeMedis.koreksi',

            // Seluruh versi Resume.
            'resumeMedisRiwayat.diagnosis',
            'resumeMedisRiwayat.tindakan',
            'resumeMedisRiwayat.resumeAsal',
            'resumeMedisRiwayat.koreksi',

            // Current-state verifikasi / finalisasi.
            'rekamMedisBlockchain.verifikatorDpjp',
            'rekamMedisBlockchain.finalizerKaru',

            // Riwayat verifikasi keseluruhan DPJP.
            'riwayatVerifikasiRekamMedis.verifikatorDpjp',
        ]);

        if (!$pendaftaran->resumeMedis) {
            throw new RuntimeException(
                'Resume Medis aktif belum tersedia.'
            );
        }

        return $pendaftaran;
    }

    /**
     * Melakukan verifikasi Rekam Medis keseluruhan
     * oleh DPJP.
     *
     * Proses ini hanya disimpan di MySQL dan
     * tidak melakukan transaksi blockchain.
     */
    public function verify(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): RekamMedisBlockchain {
        $this->ensureUserIsDpjp(
            $idDpjp
        );

        return DB::transaction(
            function () use (
                $pendaftaran,
                $idDpjp
            ) {
                $pendaftaranTerkunci =
                    Pendaftaran::query()
                        ->where(
                            'id_pendaftaran',
                            $pendaftaran->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $this->ensureAssignedDpjp(
                    $pendaftaranTerkunci,
                    $idDpjp
                );

                $this->ensureDokumenSiapDiverifikasi(
                    $pendaftaranTerkunci
                );

                $rekamMedisBlockchain =
                    RekamMedisBlockchain::query()
                        ->where(
                            'id_pendaftaran',
                            $pendaftaranTerkunci
                                ->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->first();

                $this->ensureBelumDiverifikasi(
                    $rekamMedisBlockchain
                );

                $this->ensureBelumMasukFinalisasi(
                    $rekamMedisBlockchain
                );

                /*
                 * Jika current-state belum diverifikasi,
                 * tidak boleh masih terdapat riwayat
                 * verifikasi yang dianggap valid.
                 */
                $adaRiwayatAktif =
                    RiwayatVerifikasiRekamMedis::query()
                        ->where(
                            'id_pendaftaran',
                            $pendaftaranTerkunci
                                ->id_pendaftaran
                        )
                        ->whereNull(
                            'invalidated_at'
                        )
                        ->exists();

                if ($adaRiwayatAktif) {
                    throw new RuntimeException(
                        'Ditemukan riwayat verifikasi Rekam Medis yang masih aktif. Status verifikasi tidak konsisten.'
                    );
                }

                $waktuVerifikasi = now();

                if (!$rekamMedisBlockchain) {
                    $rekamMedisBlockchain =
                        new RekamMedisBlockchain();

                    $rekamMedisBlockchain
                        ->id_pendaftaran =
                        $pendaftaranTerkunci
                            ->id_pendaftaran;

                    $rekamMedisBlockchain
                        ->status_finalisasi =
                        'idle';
                }

                $rekamMedisBlockchain
                    ->verified_by_dpjp =
                    $idDpjp;

                $rekamMedisBlockchain
                    ->verified_at_dpjp =
                    $waktuVerifikasi;

                $rekamMedisBlockchain->save();

                RiwayatVerifikasiRekamMedis::create([
                    'id_pendaftaran' =>
                        $pendaftaranTerkunci
                            ->id_pendaftaran,

                    'verified_by_dpjp' =>
                        $idDpjp,

                    'verified_at_dpjp' =>
                        $waktuVerifikasi,

                    'invalidated_at' =>
                        null,
                ]);

                return $rekamMedisBlockchain
                    ->refresh()
                    ->load(
                        'verifikatorDpjp'
                    );
            }
        );
    }

    /**
     * Memastikan seluruh dokumen current-state
     * sudah memenuhi syarat verifikasi keseluruhan.
     */
    private function ensureDokumenSiapDiverifikasi(
        Pendaftaran $pendaftaran
    ): void {
        if (
            $pendaftaran->status_perawatan
            !== 'Selesai'
        ) {
            throw new RuntimeException(
                'Rekam Medis belum dapat diverifikasi karena proses rawat inap belum selesai.'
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

        $cpptsAktif =
            $pendaftaran
                ->cppts()
                ->where(
                    'is_active',
                    true
                );

        if (
            !(clone $cpptsAktif)->exists()
        ) {
            throw new RuntimeException(
                'CPPT aktif tidak ditemukan.'
            );
        }

        $adaCpptBelumDiverifikasi =
            (clone $cpptsAktif)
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
                ->exists();

        if ($adaCpptBelumDiverifikasi) {
            throw new RuntimeException(
                'Masih terdapat CPPT aktif yang belum diverifikasi oleh DPJP.'
            );
        }
    }

    /**
     * Memastikan Rekam Medis belum memiliki
     * verifikasi keseluruhan DPJP yang masih aktif.
     */
    private function ensureBelumDiverifikasi(
        ?RekamMedisBlockchain $rekamMedisBlockchain
    ): void {
        if (
            $rekamMedisBlockchain
            && (
                $rekamMedisBlockchain
                    ->verified_by_dpjp
                !== null
                || $rekamMedisBlockchain
                    ->verified_at_dpjp
                !== null
            )
        ) {
            throw new RuntimeException(
                'Rekam Medis sudah diverifikasi oleh DPJP.'
            );
        }
    }

    /**
     * Verifikasi DPJP tidak boleh dilakukan ketika
     * proses finalisasi blockchain sudah dimulai
     * atau Rekam Medis telah selesai difinalisasi.
     */
    private function ensureBelumMasukFinalisasi(
        ?RekamMedisBlockchain $rekamMedisBlockchain
    ): void {
        if (!$rekamMedisBlockchain) {
            return;
        }

        if (
            $rekamMedisBlockchain->locked_at
            !== null
        ) {
            throw new RuntimeException(
                'Rekam Medis sedang terkunci untuk proses finalisasi.'
            );
        }

        if (
            in_array(
                $rekamMedisBlockchain
                    ->status_finalisasi,
                [
                    'processing',
                    'submitted',
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'Rekam Medis sedang dalam proses finalisasi blockchain.'
            );
        }

        if (
            $rekamMedisBlockchain
                ->status_finalisasi
            === 'finalized'
        ) {
            throw new RuntimeException(
                'Rekam Medis sudah difinalisasi dan tidak dapat diverifikasi ulang.'
            );
        }
    }

    /**
     * Memastikan pengguna memang memiliki role DPJP.
     */
    private function ensureUserIsDpjp(
        int $idDpjp
    ): void {
        $user =
            User::query()
                ->findOrFail(
                    $idDpjp
                );

        if (
            $user->getRawRole()
            !== 'DPJP'
        ) {
            throw new RuntimeException(
                'Akses ditolak. Pengguna bukan DPJP.'
            );
        }
    }

    /**
     * Memastikan pendaftaran memang menjadi
     * tanggung jawab DPJP yang sedang login.
     */
    private function ensureAssignedDpjp(
        Pendaftaran $pendaftaran,
        int $idDpjp
    ): void {
        if (
            (int) $pendaftaran->id_dpjp
            !== $idDpjp
        ) {
            throw new RuntimeException(
                'Akses ditolak. Rekam Medis ini bukan tanggung jawab DPJP yang sedang login.'
            );
        }
    }
}