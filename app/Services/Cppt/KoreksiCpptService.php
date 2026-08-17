<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KoreksiCpptService
{
    /**
     * Memastikan versi CPPT masih dapat dikoreksi.
     */
    public function pastikanCpptSiapDikoreksi(
        Cppt $cppt
    ): void {
        if (!$cppt->isAktif()) {
            throw new RuntimeException(
                'Versi CPPT ini sudah tidak aktif.'
            );
        }

        $cppt->loadMissing([
            'pendaftaran',
        ]);

        if (!$cppt->pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran CPPT tidak ditemukan.'
            );
        }

        if (
            !in_array(
                $cppt->pendaftaran->status_perawatan,
                [
                    'Dirawat',
                    'Selesai',
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'CPPT tidak dapat dikoreksi karena pendaftaran pasien tidak aktif.'
            );
        }

        $this->pastikanRekamMedisBelumDikunci(
            $cppt->id_pendaftaran
        );
    }

    /**
     * Membuat versi koreksi CPPT langsung di MySQL.
     *
     * Versi lama dinonaktifkan dan versi baru menjadi
     * versi aktif. Versi koreksi wajib diverifikasi
     * ulang oleh DPJP.
     */
    public function koreksi(
        Cppt $cpptAsal,
        CpptDTO $dto
    ): Cppt {
        if (!$dto->is_koreksi) {
            throw new RuntimeException(
                'Data yang dikirim bukan merupakan koreksi CPPT.'
            );
        }

        if (
            (int) $dto->cppt_id_asal
            !== (int) $cpptAsal->id_cppt
        ) {
            throw new RuntimeException(
                'Data CPPT asal tidak sesuai.'
            );
        }

        return DB::transaction(
            function () use (
                $cpptAsal,
                $dto
            ) {
                /*
                 * Lock versi CPPT asal agar dua proses koreksi
                 * tidak dapat berjalan bersamaan.
                 */
                $cpptAktif = Cppt::query()
                    ->where(
                        'id_cppt',
                        $cpptAsal->id_cppt
                    )
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->pastikanCpptSiapDikoreksi(
                    $cpptAktif
                );

                if (
                    (int) $dto->id_pendaftaran
                    !== (int) $cpptAktif->id_pendaftaran
                ) {
                    throw new RuntimeException(
                        'Data pendaftaran koreksi CPPT tidak sesuai.'
                    );
                }

                $versiBaru =
                    ((int) $cpptAktif->versi) + 1;

                /*
                 * Versi sebelumnya tetap disimpan sebagai
                 * riwayat, tetapi tidak lagi menjadi versi aktif.
                 */
                $cpptAktif->update([
                    'is_active' => false,
                ]);

                /*
                 * Setiap versi koreksi merupakan full snapshot.
                 * Nilai yang tidak diubah menggunakan data dari
                 * versi sebelumnya.
                 */
                $cpptKoreksi = Cppt::create([
                    'id_pendaftaran' =>
                        $cpptAktif->id_pendaftaran,

                    'id_user' =>
                        $dto->id_user,

                    'cppt_ke' =>
                        $cpptAktif->cppt_ke,

                    'versi' =>
                        $versiBaru,

                    'is_active' =>
                        true,

                    'waktu_catatan' =>
                        $dto->waktu_catatan,

                    'subjektif' =>
                        $dto->subjektif
                            ?? $cpptAktif->subjektif,

                    'objektif' =>
                        $dto->objektif
                            ?? $cpptAktif->objektif,

                    'asesmen' =>
                        $dto->asesmen
                            ?? $cpptAktif->asesmen,

                    'plan' =>
                        $dto->plan
                            ?? $cpptAktif->plan,

                    'instruksi' =>
                        $dto->instruksi
                            ?? $cpptAktif->instruksi,

                    'is_koreksi' =>
                        true,

                    'cppt_id_asal' =>
                        $cpptAktif->id_cppt,

                    /*
                     * Versi koreksi belum diverifikasi DPJP,
                     * sehingga wajib melalui verifikasi ulang.
                     */
                    'verified_by_dpjp' =>
                        null,

                    'verified_at_dpjp' =>
                        null,
                ]);

                /*
                 * Perubahan data klinis setelah verifikasi
                 * Rekam Medis keseluruhan membatalkan
                 * current-state dan riwayat verifikasi aktif.
                 */
                $this
                    ->resetVerifikasiRekamMedisDpjpJikaAda(
                        $cpptAktif->id_pendaftaran
                    );

                return $cpptKoreksi;
            }
        );
    }

    /**
     * Koreksi tidak diperbolehkan ketika finalisasi blockchain
     * sedang berlangsung atau telah selesai.
     */
    private function pastikanRekamMedisBelumDikunci(
        int $idPendaftaran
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
                'CPPT tidak dapat dikoreksi karena rekam medis sedang atau sudah difinalisasi.'
            );
        }
    }

    /**
     * Perubahan CPPT setelah verifikasi keseluruhan oleh DPJP
     * membuat verifikasi tersebut tidak lagi berlaku.
     *
     * Current-state dikembalikan menjadi belum diverifikasi,
     * sedangkan riwayat verifikasi yang sebelumnya masih
     * berlaku diberi waktu invalidasi.
     */
    private function resetVerifikasiRekamMedisDpjpJikaAda(
        int $idPendaftaran
    ): void {
        $rekamMedis = DB::table(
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
         * dinyatakan tidak berlaku akibat koreksi.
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
}