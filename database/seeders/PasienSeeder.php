<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PasienSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $waktuSekarang = now();

        DB::table('pasiens')->insert([
            [
                'no_rm'         => 'RM000001',
                'nik'           => '9999991204880001',
                'nama_lengkap'  => 'Andi Saputra',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1988-04-12',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Melati No. 12, Cirebon',
                'no_telepon'    => '080000000001',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000002',
                'nik'           => '9999996109950002',
                'nama_lengkap'  => 'Siti Rahmawati',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '1995-09-21',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Mawar No. 8, Majalengka',
                'no_telepon'    => '080000000002',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000003',
                'nik'           => '9999990302620003',
                'nama_lengkap'  => 'Budi Santoso',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1962-02-03',
                'agama'         => 'Kristen',
                'alamat'        => 'Jl. Kenanga No. 21, Cirebon',
                'no_telepon'    => '080000000003',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000004',
                'nik'           => '9999995711820004',
                'nama_lengkap'  => 'Dewi Lestari',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '1982-11-17',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Flamboyan No. 6, Kuningan',
                'no_telepon'    => '080000000004',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000005',
                'nik'           => '9999992506700005',
                'nama_lengkap'  => 'Rudi Hartono',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1970-06-25',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Anggrek No. 15, Indramayu',
                'no_telepon'    => '080000000005',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000006',
                'nik'           => '9999994901010006',
                'nama_lengkap'  => 'Nur Aisyah',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '2001-01-09',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Dahlia No. 4, Cirebon',
                'no_telepon'    => '080000000006',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000007',
                'nik'           => '9999993012580007',
                'nama_lengkap'  => 'Agus Setiawan',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1958-12-30',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Teratai No. 19, Majalengka',
                'no_telepon'    => '080000000007',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000008',
                'nik'           => '9999995405760008',
                'nama_lengkap'  => 'Maria Fransiska',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '1976-05-14',
                'agama'         => 'Katholik',
                'alamat'        => 'Jl. Cempaka No. 10, Cirebon',
                'no_telepon'    => '080000000008',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000009',
                'nik'           => '9999990608990009',
                'nama_lengkap'  => 'Fajar Maulana',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1999-08-06',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Kamboja No. 3, Kuningan',
                'no_telepon'    => '080000000009',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
            [
                'no_rm'         => 'RM000010',
                'nik'           => '9999995903670010',
                'nama_lengkap'  => 'Lina Marlina',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '1967-03-19',
                'agama'         => 'Islam',
                'alamat'        => 'Jl. Bougenville No. 17, Indramayu',
                'no_telepon'    => '080000000010',
                'created_at'    => $waktuSekarang,
                'updated_at'    => $waktuSekarang,
            ],
        ]);
    }
}