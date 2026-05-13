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
        $ruangans = DB::table('ruangans')
            ->join('kelass', 'ruangans.id_kelas', '=', 'kelass.id_kelas')
            ->select(
                'ruangans.id_ruangan',
                'ruangans.nama_ruangan',
                'kelass.nama_kelas'
            )
            ->get();

        foreach ($ruangans as $ruangan) {
            $jumlahKasur = match ($ruangan->nama_kelas) {
                'Kelas VIP' => 1,
                'Kelas 1' => 2,
                'Kelas 2' => 3,
                'Kelas 3' => 4,
                default => 1,
            };

            for ($i = 1; $i <= $jumlahKasur; $i++) {
                DB::table('kasurs')->insert([
                    'nomor_kasur' => 'Bed ' . $i,
                    'id_ruangan' => $ruangan->id_ruangan,
                    'status' => 'Tersedia',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}