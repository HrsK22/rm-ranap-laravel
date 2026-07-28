<?php

namespace App\Services\Cppt;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use Carbon\Carbon;
use RuntimeException;

class CpptIpfsPayloadService
{
    /**
     * Membentuk payload JSON CPPT awal.
     */
    public function buatPayloadAwal(
        Pendaftaran $pendaftaran,
        array $cpptData,
        ?string $walletAddressPerawat = null
    ): array {
        $pendaftaran->loadMissing([
            'pasien',
            'dpjp',
            'kasur.ruangan',
        ]);

        return [
            'jenis_dokumen' => 'CPPT',

            'generated_at' =>
                Carbon::now()->toIso8601String(),

            'identitas_pasien' =>
                $this->buatIdentitasPasien(
                    $pendaftaran
                ),

            'informasi_pendaftaran' =>
                $this->buatInformasiPendaftaran(
                    $pendaftaran
                ),

            'pembuat_cppt' => [
                'wallet_address_perawat' =>
                    $walletAddressPerawat,
            ],

            /*
             * Isi klinis yang berlaku pada dokumen CPPT.
             */
            'cppt' =>
                $this->normalisasiDataCppt(
                    $cpptData
                ),
        ];
    }

    /**
     * Membentuk payload JSON CPPT koreksi.
     *
     * Struktur utama dibuat sama dengan CPPT awal.
     * Data klinis terbaru disimpan pada field "cppt".
     *
     * Informasi dokumen asal dan data sebelum koreksi
     * disimpan pada objek "koreksi".
     */
    public function buatPayloadKoreksi(
        Cppt $cpptAsal,
        array $cpptDataKoreksi,
        ?string $walletAddressPerawat = null
    ): array {
        $cpptAsal->loadMissing([
            'pendaftaran.pasien',
            'pendaftaran.dpjp',
            'pendaftaran.kasur.ruangan',
        ]);

        $pendaftaran =
            $cpptAsal->pendaftaran;

        if (!$pendaftaran) {
            throw new RuntimeException(
                'Data pendaftaran CPPT asal tidak ditemukan.'
            );
        }

        /*
         * generated_at dan waktu_koreksi menggunakan
         * satu nilai waktu yang sama.
         */
        $waktuKoreksi =
            Carbon::now()->toIso8601String();

        $dataLama =
            $this->normalisasiDataCppt([
                'waktu_catatan' =>
                    $cpptAsal->waktu_catatan,

                'subjektif' =>
                    $cpptAsal->subjektif,

                'objektif' =>
                    $cpptAsal->objektif,

                'asesmen' =>
                    $cpptAsal->asesmen,

                'plan' =>
                    $cpptAsal->plan,

                'instruksi' =>
                    $cpptAsal->instruksi,
            ]);

        $dataCpptKoreksi =
            $this->normalisasiDataCppt(
                $cpptDataKoreksi
            );

        return [
            'jenis_dokumen' =>
                'CPPT_KOREKSI',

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
             * Pembuat dokumen CPPT yang sekarang berlaku.
             * Pada koreksi, wallet ini adalah wallet
             * perawat yang membuat koreksi.
             */
            'pembuat_cppt' => [
                'wallet_address_perawat' =>
                    $walletAddressPerawat,
            ],

            /*
             * Isi klinis terbaru setelah koreksi.
             */
            'cppt' =>
                $dataCpptKoreksi,

            /*
             * Referensi dokumen CPPT asal dan data lama.
             */
            'koreksi' => [
                'id_cppt_asal' =>
                    $cpptAsal->id_cppt,

                'cid_cppt_asal' =>
                    $cpptAsal->cid_ipfs,

                'blockchain_cppt_index_asal' =>
                    $cpptAsal
                        ->blockchain_cppt_index,

                'waktu_koreksi' =>
                    $waktuKoreksi,

                'data_lama' =>
                    $dataLama,
            ],
        ];
    }

    /**
     * Membentuk identitas pasien.
     */
    private function buatIdentitasPasien(
        Pendaftaran $pendaftaran
    ): array {
        return [
            'no_rm' =>
                $pendaftaran
                    ->pasien
                    ?->no_rm,

            'nik' =>
                $pendaftaran
                    ->pasien
                    ?->nik,

            'nama_lengkap' =>
                $pendaftaran
                    ->pasien
                    ?->nama_lengkap,

            'jenis_kelamin' =>
                $pendaftaran
                    ->pasien
                    ?->jenis_kelamin,

            'tanggal_lahir' =>
                $pendaftaran
                    ->pasien
                    ?->tanggal_lahir
                    ?->toDateString(),
        ];
    }

    /**
     * Membentuk informasi pendaftaran pasien.
     */
    private function buatInformasiPendaftaran(
        Pendaftaran $pendaftaran
    ): array {
        return [
            'id_pendaftaran' =>
                $pendaftaran
                    ->id_pendaftaran,

            'no_registrasi' =>
                $pendaftaran
                    ->no_registrasi,

            'tanggal_masuk' =>
                $pendaftaran
                    ->tanggal_masuk
                    ?->toIso8601String(),

            'tanggal_keluar' =>
                $pendaftaran
                    ->tanggal_keluar
                    ?->toIso8601String(),

            'dpjp' =>
                $pendaftaran
                    ->dpjp
                    ?->nama_lengkap,

            'ruangan' =>
                $pendaftaran
                    ->kasur
                    ?->ruangan
                    ?->nama_ruangan,

            'nomor_kasur' =>
                $pendaftaran
                    ->kasur
                    ?->nomor_kasur,
        ];
    }

    /**
     * Menyeragamkan struktur isi klinis CPPT.
     */
    private function normalisasiDataCppt(
        array $data
    ): array {
        $waktuCatatan =
            $data['waktu_catatan'] ?? null;

        return [
            'waktu_catatan' =>
                $waktuCatatan !== null
                && $waktuCatatan !== ''
                    ? Carbon::parse(
                        $waktuCatatan
                    )->toIso8601String()
                    : null,

            'subjektif' =>
                $data['subjektif'] ?? null,

            'objektif' =>
                $data['objektif'] ?? null,

            'asesmen' =>
                $data['asesmen'] ?? null,

            'plan' =>
                $data['plan'] ?? null,

            'instruksi' =>
                $data['instruksi'] ?? null,
        ];
    }
}