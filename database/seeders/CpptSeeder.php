<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class CpptSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('id_ID');

        $pendaftarans = DB::table('pendaftarans')->get();

        $perawat = DB::table('users')
            ->where('role', 'Perawat')
            ->first();

        $dpjp = DB::table('users')
            ->where('role', 'DPJP')
            ->first();

        foreach ($pendaftarans as $index => $pendaftaran) {

            // hanya 2 pasien pertama yang sudah diverifikasi
            $isVerified = $index < 2;

            for ($i = 1; $i <= 5; $i++) {
                DB::table('cppts')->insert([
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'id_user'        => $perawat->id_user,
                    'waktu_catatan'  => now()->subDays(5 - $i),

                    'subjektif'      => $faker->sentence(8),
                    'objektif'       => $faker->sentence(8),
                    'asesmen'        => $faker->sentence(8),
                    'plan'           => $faker->sentence(8),
                    'instruksi'      => $faker->sentence(8),

                    'verified_by'    => $isVerified ? $dpjp->id_user : null,
                    'verified_at'    => $isVerified ? now() : null,

                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            }
        }
    }
}