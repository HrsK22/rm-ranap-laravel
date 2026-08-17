<?php

namespace App\Services\ResumeMedis;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KoreksiResumeMedisService
{
    /**
     * Memastikan Resume Medis masih dapat dikoreksi.
     */
    public function pastikanResumeSiapDikoreksi(
        ResumeMedis $resume
    ): void {
        if (!$resume->isAktif()) {
            throw new RuntimeException(
                'Versi Resume Medis ini sudah tidak aktif.'
            );
        }

        $pendaftaran =
            Pendaftaran::findOrFail(
                $resume->id_pendaftaran
            );

        if (
            $pendaftaran->status_perawatan
            !== 'Selesai'
        ) {
            throw new RuntimeException(
                'Resume Medis hanya dapat dikoreksi setelah proses rawat inap selesai.'
            );
        }

        $this->ensureRekamMedisBelumDikunci(
            $resume->id_pendaftaran
        );
    }

    /**
     * Menyimpan koreksi Resume Medis sebagai versi baru
     * di MySQL.
     */
    public function koreksi(
        ResumeMedis $resumeAsal,
        ResumeMedisDTO $dto
    ): ResumeMedis {
        if (!$dto->is_koreksi) {
            throw new RuntimeException(
                'Data yang dikirim bukan koreksi Resume Medis.'
            );
        }

        if (
            $dto->resume_id_asal
            !== (int) $resumeAsal->id_resume
        ) {
            throw new RuntimeException(
                'Resume Medis asal tidak sesuai.'
            );
        }

        $pendaftaran =
            Pendaftaran::findOrFail(
                $resumeAsal->id_pendaftaran
            );

        $this->ensureDpjpCanAccessPendaftaran(
            pendaftaran:
                $pendaftaran,

            idDpjp:
                $dto->id_dpjp
        );

        return DB::transaction(
            function () use (
                $resumeAsal,
                $dto
            ) {
                /*
                 * Lock Resume asal agar tidak terjadi
                 * koreksi ganda secara bersamaan.
                 */
                $resumeAktif =
                    ResumeMedis::query()
                        ->where(
                            'id_resume',
                            $resumeAsal->id_resume
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $this->pastikanResumeSiapDikoreksi(
                    $resumeAktif
                );

                /*
                 * Pastikan DPJP masih merupakan DPJP
                 * untuk pendaftaran ini saat transaksi
                 * benar-benar dilakukan.
                 */
                $pendaftaran =
                    Pendaftaran::query()
                        ->where(
                            'id_pendaftaran',
                            $resumeAktif->id_pendaftaran
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $this->ensureDpjpCanAccessPendaftaran(
                    pendaftaran:
                        $pendaftaran,

                    idDpjp:
                        $dto->id_dpjp
                );

                $versiBaru =
                    ((int) $resumeAktif->versi) + 1;

                /*
                 * Versi lama tetap disimpan sebagai
                 * riwayat tetapi tidak lagi aktif.
                 */
                $resumeAktif->update([
                    'is_active' =>
                        false,
                ]);

                /*
                 * Versi koreksi disimpan sebagai
                 * full snapshot.
                 */
                $resumeKoreksi =
                    ResumeMedis::create([
                        'id_pendaftaran' =>
                            $resumeAktif->id_pendaftaran,

                        'versi' =>
                            $versiBaru,

                        'is_active' =>
                            true,

                        'indikasi_dirawat' =>
                            $dto->indikasi_dirawat
                            ?? $resumeAktif->indikasi_dirawat,

                        'diagnosa_masuk' =>
                            $dto->diagnosa_masuk
                            ?? $resumeAktif->diagnosa_masuk,

                        'ringkasan_riwayat_penyakit' =>
                            $dto->ringkasan_riwayat_penyakit
                            ?? $resumeAktif->ringkasan_riwayat_penyakit,

                        'pemeriksaan_fisik' =>
                            $dto->pemeriksaan_fisik
                            ?? $resumeAktif->pemeriksaan_fisik,

                        'lab_usg_ekg_ctg' =>
                            $dto->lab_usg_ekg_ctg
                            ?? $resumeAktif->lab_usg_ekg_ctg,

                        'alergi' =>
                            $dto->alergi
                            ?? $resumeAktif->alergi,

                        'diet' =>
                            $dto->diet
                            ?? $resumeAktif->diet,

                        'instruksi_edukasi' =>
                            $dto->instruksi_edukasi
                            ?? $resumeAktif->instruksi_edukasi,

                        'terapi_selama_dirawat' =>
                            $dto->terapi_selama_dirawat
                            ?? $resumeAktif->terapi_selama_dirawat,

                        'cara_pulang' =>
                            $dto->cara_pulang
                            ?? $resumeAktif->cara_pulang,

                        'is_koreksi' =>
                            true,

                        'resume_id_asal' =>
                            $resumeAktif->id_resume,
                    ]);

                /*
                 * Setiap versi Resume mempunyai snapshot
                 * diagnosis dan tindakan masing-masing.
                 */
                $resumeKoreksi
                    ->diagnosis()
                    ->sync(
                        $dto->diagnosis_ids
                    );

                $resumeKoreksi
                    ->tindakan()
                    ->sync(
                        $dto->tindakan_ids
                    );

                /*
                 * Jika sebelumnya verifikasi keseluruhan
                 * Rekam Medis oleh DPJP sudah dilakukan,
                 * koreksi Resume membatalkan current-state
                 * verifikasi tersebut.
                 *
                 * Setelah koreksi, DPJP harus melakukan
                 * verifikasi Rekam Medis keseluruhan lagi.
                 */
                $this->resetVerifikasiRekamMedisDpjp(
                    $resumeAktif->id_pendaftaran
                );

                return $resumeKoreksi->load([
                    'diagnosis',
                    'tindakan',
                    'resumeAsal',
                ]);
            }
        );
    }

    /**
     * Rekam medis tidak boleh dikoreksi apabila
     * sudah memasuki proses finalisasi atau telah final.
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
                'Resume Medis tidak dapat dikoreksi karena rekam medis sedang atau sudah difinalisasi.'
            );
        }
    }

    /**
     * Koreksi data klinis membatalkan verifikasi
     * keseluruhan DPJP yang sebelumnya telah dilakukan.
     */
    private function resetVerifikasiRekamMedisDpjp(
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
                    'verified_by_dpjp',
                    'verified_at_dpjp',
                ]);

        if (!$rekamMedis) {
            return;
        }

        if (
            $rekamMedis->verified_by_dpjp === null
            && $rekamMedis->verified_at_dpjp === null
        ) {
            return;
        }

        $waktuInvalidasi = now();

        /*
        * Reset current-state verifikasi Rekam Medis.
        */
        DB::table(
            'rekam_medis_blockchains'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->update([
                'verified_by_dpjp' =>
                    null,

                'verified_at_dpjp' =>
                    null,

                'updated_at' =>
                    $waktuInvalidasi,
            ]);

        /*
        * Riwayat verifikasi yang masih berlaku
        * dinyatakan tidak berlaku akibat koreksi Resume.
        */
        DB::table(
            'riwayat_verifikasi_rekam_medis'
        )
            ->where(
                'id_pendaftaran',
                $idPendaftaran
            )
            ->whereNull(
                'invalidated_at'
            )
            ->update([
                'invalidated_at' =>
                    $waktuInvalidasi,

                'updated_at' =>
                    $waktuInvalidasi,
            ]);
    }

    /**
     * Memastikan Resume hanya dapat dikoreksi
     * oleh DPJP yang menangani pasien tersebut.
     */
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