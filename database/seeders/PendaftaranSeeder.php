<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PendaftaranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pasiens = DB::table('pasiens')->take(3)->get();

        $kasurs = DB::table('kasurs')
            ->where('status', 'Tersedia')
            ->take(3)
            ->get();

        $dpjp = DB::table('users')
            ->where('role', 'DPJP')
            ->first();

        foreach ($pasiens as $index => $pasien) {
            DB::table('pendaftarans')->insert([
                'no_registrasi'    => 'REG-' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'id_pasien'        => $pasien->id_pasien,
                'id_kasur'         => $kasurs[$index]->id_kasur,
                'id_dpjp'          => $dpjp->id_user,
                'tanggal_masuk'    => now()->subDays(rand(1, 5)),
                'tanggal_keluar'   => null,
                'status_perawatan' => 'Dirawat',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            DB::table('kasurs')
                ->where('id_kasur', $kasurs[$index]->id_kasur)
                ->update([
                    'status' => 'Terisi',
                    'updated_at' => now(),
                ]);
        }
    }
}