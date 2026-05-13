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
        $kelasList = DB::table('kelass')->get();

        foreach ($kelasList as $kelas) {
            for ($i = 1; $i <= 3; $i++) {
                DB::table('ruangans')->insert([
                    'nama_ruangan' => $kelas->nama_kelas . ' - Ruangan ' . $i,
                    'id_kelas' => $kelas->id_kelas,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}