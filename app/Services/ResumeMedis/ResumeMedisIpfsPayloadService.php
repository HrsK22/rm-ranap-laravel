<?php

namespace App\Services\ResumeMedis;

use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use RuntimeException;

class ResumeMedisIpfsPayloadService
{
    /**
     * Membentuk payload Resume Medis awal.
     */
    public function buatPayloadAwal(
        Pendaftaran $pendaftaran,
        array $resumeData,
        array $diagnosis = [],
        array $tindakan = [],
        ?string $walletAddressDpjp = null
    ): array {
        $pendaftaran->loadMissing([
            'pasien',
            'dpjp',
            'kasur.ruangan',
        ]);

        $this->pastikanPendaftaranLengkap(
            $pendaftaran
        );

        return [
            'jenis_dokumen' =>
                'RESUME_MEDIS',

            'generated_at' =>
                now()->toIso8601String(),

            'identitas_pasien' =>
                $this->buatIdentitasPasien(
                    $pendaftaran
                ),

            'informasi_pendaftaran' =>
                $this->buatInformasiPendaftaran(
                    $pendaftaran
                ),

            'pembuat_resume' => [
                'wallet_address_dpjp' =>
                    $walletAddressDpjp,
            ],

            /*
             * Data Resume Medis yang berlaku.
             */
            'resume_medis' =>
                $this->normalisasiDataResume(
                    resumeData: $resumeData,
                    diagnosis: $diagnosis,
                    tindakan: $tindakan
                ),
        ];
    }

    /**
     * Membentuk payload koreksi Resume Medis.
     *
     * Struktur utamanya sama dengan payload awal.
     * Perbedaannya hanya terdapat tambahan bagian koreksi.
     */
    public function buatPayloadKoreksi(
        ResumeMedis $resumeAsal,
        array $resumeDataKoreksi,
        array $diagnosisKoreksi = [],
        array $tindakanKoreksi = [],
        ?string $walletAddressDpjp = null
    ): array {
        $resumeAsal->loadMissing([
            'pendaftaran.pasien',
            'pendaftaran.dpjp',
            'pendaftaran.kasur.ruangan',
            'diagnosis',
            'tindakan',
        ]);

        $pendaftaran = $resumeAsal->pendaftaran;

        if (!$pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran Resume Medis asal tidak ditemukan.'
            );
        }

        $this->pastikanPendaftaranLengkap(
            $pendaftaran
        );

        if (empty($resumeAsal->cid_ipfs)) {
            throw new RuntimeException(
                'CID IPFS Resume Medis asal tidak ditemukan.'
            );
        }

        $waktuKoreksi = now()->toIso8601String();

        $dataLama = $this->normalisasiDataResume(
            resumeData: [
                'indikasi_dirawat' =>
                    $resumeAsal->indikasi_dirawat,

                'diagnosa_masuk' =>
                    $resumeAsal->diagnosa_masuk,

                'ringkasan_riwayat_penyakit' =>
                    $resumeAsal
                        ->ringkasan_riwayat_penyakit,

                'pemeriksaan_fisik' =>
                    $resumeAsal->pemeriksaan_fisik,

                'lab_usg_ekg_ctg' =>
                    $resumeAsal->lab_usg_ekg_ctg,

                'alergi' =>
                    $resumeAsal->alergi,

                'diet' =>
                    $resumeAsal->diet,

                'instruksi_edukasi' =>
                    $resumeAsal->instruksi_edukasi,

                'terapi_selama_dirawat' =>
                    $resumeAsal
                        ->terapi_selama_dirawat,

                'cara_pulang' =>
                    $resumeAsal->cara_pulang,
            ],

            diagnosis: $resumeAsal->diagnosis
                ->map(
                    fn ($diagnosis) => [
                        'kode' =>
                            $diagnosis->kode,

                        'nama' =>
                            $diagnosis->nama_diagnosis,
                    ]
                )
                ->values()
                ->all(),

            tindakan: $resumeAsal->tindakan
                ->map(
                    fn ($tindakan) => [
                        'kode' =>
                            $tindakan->kode,

                        'nama' =>
                            $tindakan->nama_tindakan,
                    ]
                )
                ->values()
                ->all()
        );

        $dataKoreksi = $this->normalisasiDataResume(
            resumeData: $resumeDataKoreksi,
            diagnosis: $diagnosisKoreksi,
            tindakan: $tindakanKoreksi
        );

        return [
            /*
             * Tetap sama dengan Resume Medis awal.
             * Dokumen koreksi dikenali dari bagian koreksi.
             */
            'jenis_dokumen' =>
                'RESUME_MEDIS_KOREKSI',

            'generated_at' =>
                $waktuKoreksi,

            'identitas_pasien' =>
                $this->buatIdentitasPasien(
                    $pendaftaran
                ),

            'informasi_pendaftaran' =>
                $this->buatInformasiPendaftaran(
                    $pendaftaran
                ),

            /*
             * Identitas pembuat hanya menggunakan
             * wallet address DPJP agar konsisten.
             */
            'pembuat_resume' => [
                'wallet_address_dpjp' =>
                    $walletAddressDpjp,
            ],

            /*
             * Data terbaru yang berlaku setelah koreksi.
             */
            'resume_medis' =>
                $dataKoreksi,

            /*
             * Informasi tambahan khusus dokumen koreksi.
             */
            'koreksi' => [
                'id_resume_asal' =>
                    $resumeAsal->id_resume,

                'cid_resume_asal' =>
                    $resumeAsal->cid_ipfs,

                'waktu_koreksi' =>
                    $waktuKoreksi,

                /*
                 * Data Resume Medis sebelum dikoreksi.
                 */
                'data_lama' =>
                    $dataLama,
            ],
        ];
    }

    /**
     * Membentuk bagian identitas pasien.
     */
    private function buatIdentitasPasien(
        Pendaftaran $pendaftaran
    ): array {
        return [
            'no_rm' =>
                $pendaftaran->pasien->no_rm,

            'nik' =>
                $pendaftaran->pasien->nik,

            'nama_lengkap' =>
                $pendaftaran->pasien
                    ->nama_lengkap,

            'jenis_kelamin' =>
                $pendaftaran->pasien
                    ->jenis_kelamin,

            'tanggal_lahir' =>
                $pendaftaran->pasien
                    ->tanggal_lahir
                    ?->toDateString(),
        ];
    }

    /**
     * Membentuk bagian informasi pendaftaran.
     */
    private function buatInformasiPendaftaran(
        Pendaftaran $pendaftaran
    ): array {
        return [
            'id_pendaftaran' =>
                $pendaftaran->id_pendaftaran,

            'no_registrasi' =>
                $pendaftaran->no_registrasi,

            'tanggal_masuk' =>
                $pendaftaran->tanggal_masuk
                    ?->toIso8601String(),

            'tanggal_keluar' =>
                $pendaftaran->tanggal_keluar
                    ?->toIso8601String(),

            'dpjp' =>
                $pendaftaran->dpjp
                    ?->nama_lengkap,

            'ruangan' =>
                $pendaftaran->kasur
                    ?->ruangan
                    ?->nama_ruangan,

            'nomor_kasur' =>
                $pendaftaran->kasur
                    ?->nomor_kasur,
        ];
    }

    /**
     * Menyeragamkan struktur data Resume Medis awal
     * dan Resume Medis koreksi.
     */
    private function normalisasiDataResume(
        array $resumeData,
        array $diagnosis = [],
        array $tindakan = []
    ): array {
        return [
            'indikasi_dirawat' =>
                $resumeData['indikasi_dirawat']
                    ?? null,

            'diagnosa_masuk' =>
                $resumeData['diagnosa_masuk']
                    ?? null,

            'ringkasan_riwayat_penyakit' =>
                $resumeData[
                    'ringkasan_riwayat_penyakit'
                ] ?? null,

            'pemeriksaan_fisik' =>
                $resumeData['pemeriksaan_fisik']
                    ?? null,

            'lab_usg_ekg_ctg' =>
                $resumeData['lab_usg_ekg_ctg']
                    ?? null,

            'alergi' =>
                $resumeData['alergi']
                    ?? null,

            'diet' =>
                $resumeData['diet']
                    ?? null,

            'instruksi_edukasi' =>
                $resumeData['instruksi_edukasi']
                    ?? null,

            'terapi_selama_dirawat' =>
                $resumeData[
                    'terapi_selama_dirawat'
                ] ?? null,

            'cara_pulang' =>
                $resumeData['cara_pulang']
                    ?? null,

            'diagnosis_akhir' =>
                array_values($diagnosis),

            'tindakan_medis' =>
                array_values($tindakan),
        ];
    }

    /**
     * Memastikan data utama pendaftaran tersedia.
     */
    private function pastikanPendaftaranLengkap(
        Pendaftaran $pendaftaran
    ): void {
        if (!$pendaftaran->pasien) {
            throw new RuntimeException(
                'Data pasien pada pendaftaran tidak ditemukan.'
            );
        }

        if (empty($pendaftaran->no_registrasi)) {
            throw new RuntimeException(
                'Nomor registrasi pasien tidak ditemukan.'
            );
        }
    }
}