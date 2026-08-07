<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RuanganSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ruanganPerKelas = [
            'Kelas VIP' => 'Anggrek',
            'Kelas 1' => 'Melati',
            'Kelas 2' => 'Mawar',
            'Kelas 3' => 'Dahlia',
        ];

        $waktuSekarang = now();
        $dataRuangan = [];

        foreach ($ruanganPerKelas as $namaKelas => $namaRuangan) {
            $kelas = DB::table('kelass')
                ->where('nama_kelas', $namaKelas)
                ->first();

            if (!$kelas) {
                continue;
            }

            for ($i = 1; $i <= 3; $i++) {
                $dataRuangan[] = [
                    'nama_ruangan' => sprintf('%s %02d', $namaRuangan, $i),
                    'id_kelas' => $kelas->id_kelas,
                    'created_at' => $waktuSekarang,
                    'updated_at' => $waktuSekarang,
                ];
            }
        }

        DB::table('ruangans')->insert($dataRuangan);
    }
}