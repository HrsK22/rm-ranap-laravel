<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KasurSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $konfigurasiKelas = [
            'Kelas VIP' => [
                'kode' => 'AG',
                'jumlah_kasur' => 1,
                'menggunakan_huruf' => false,
            ],
            'Kelas 1' => [
                'kode' => 'ML',
                'jumlah_kasur' => 2,
                'menggunakan_huruf' => true,
            ],
            'Kelas 2' => [
                'kode' => 'MW',
                'jumlah_kasur' => 3,
                'menggunakan_huruf' => true,
            ],
            'Kelas 3' => [
                'kode' => 'DL',
                'jumlah_kasur' => 4,
                'menggunakan_huruf' => true,
            ],
        ];

        $ruanganList = DB::table('ruangans')
            ->join(
                'kelass',
                'ruangans.id_kelas',
                '=',
                'kelass.id_kelas'
            )
            ->select(
                'ruangans.id_ruangan',
                'ruangans.nama_ruangan',
                'kelass.nama_kelas'
            )
            ->get();

        $waktuSekarang = now();
        $dataKasur = [];

        foreach ($ruanganList as $ruangan) {
            if (!isset($konfigurasiKelas[$ruangan->nama_kelas])) {
                continue;
            }

            $konfigurasi = $konfigurasiKelas[$ruangan->nama_kelas];

            preg_match('/(\d+)$/', $ruangan->nama_ruangan, $hasil);

            if (!isset($hasil[1])) {
                continue;
            }

            $nomorRuangan = str_pad(
                $hasil[1],
                2,
                '0',
                STR_PAD_LEFT
            );

            for ($i = 1; $i <= $konfigurasi['jumlah_kasur']; $i++) {
                $penandaKasur = $konfigurasi['menggunakan_huruf']
                    ? chr(64 + $i)
                    : (string) $i;

                $dataKasur[] = [
                    'nomor_kasur' => $konfigurasi['kode']
                        . $nomorRuangan
                        . '-'
                        . $penandaKasur,
                    'id_ruangan' => $ruangan->id_ruangan,
                    'status' => 'Tersedia',
                    'created_at' => $waktuSekarang,
                    'updated_at' => $waktuSekarang,
                ];
            }
        }

        if (!empty($dataKasur)) {
            DB::table('kasurs')->insert($dataKasur);
        }
    }
}