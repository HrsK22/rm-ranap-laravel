<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class PasienSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Menggunakan Faker dengan locale Indonesia untuk data yang realistis
        $faker = Faker::create('id_ID');
        
        $pasiens = [];

        for ($i = 1; $i <= 10; $i++) {
            // Simulasi generate no_rm seperti di PasienService
            $no_rm = 'RM-' . str_pad($i, 6, '0', STR_PAD_LEFT);

            $pasiens[] = [
                'no_rm'         => $no_rm,
                // Menggunakan numerify untuk memastikan panjang NIK 16 digit angka acak
                'nik'           => $faker->unique()->numerify('32############'),
                'nama_lengkap'  => $faker->name(),
                'jenis_kelamin' => $faker->randomElement(['L', 'P']),
                'tanggal_lahir' => $faker->date('Y-m-d', '2005-12-31'), // Tanggal lahir maksimal tahun 2005
                'agama'         => $faker->randomElement(['Islam', 'Katholik', 'Kristen', 'Hindu', 'Budha', 'Lainnya']),
                'alamat'        => $faker->address(),
                'no_telepon'    => $faker->phoneNumber(),
                'created_at'    => now(),
                'updated_at'    => now(),
            ];
        }

        // Insert ke database
        DB::table('pasiens')->insert($pasiens);
    }
}