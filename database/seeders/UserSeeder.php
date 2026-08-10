<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();
        $defaultPassword = Hash::make('password123'); // Password seragam untuk kemudahan testing

        $users = [
            // 1. Akun Admin IT
            [
                'nip' => 'ADM-001',
                'nama_lengkap' => 'Administrator Sistem',
                'email' => 'admin@gmail.com',
                'password' => $defaultPassword,
                'role' => 'Admin',
                'wallet_address' => null, // Admin tidak berinteraksi langsung ke Web3
                'created_at' => $now,
                'updated_at' => $now,
            ],
            // 2. Akun Petugas Admisi
            [
                'nip' => 'REG-001',
                'nama_lengkap' => 'Siti Aminah (Admisi)',
                'email' => 'admisi@gmail.com',
                'password' => $defaultPassword,
                'role' => 'Admisi',
                'wallet_address' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            // 3. Akun Perawat
            [
                'nip' => 'PRW-001',
                'nama_lengkap' => 'Ns. Budi Santoso, S.Kep',
                'email' => 'perawat@gmail.com',
                'password' => $defaultPassword,
                'role' => 'Perawat',
                'wallet_address' => '0xe7D48B9949f91D401dbEd027Bf66d37FA0DbAe74',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            // 4. Akun Dokter DPJP
            [
                'nip' => 'DOK-001',
                'nama_lengkap' => 'dr. Handoko, Sp.PD',
                'email' => 'dokter@gmail.com',
                'password' => $defaultPassword,
                'role' => 'DPJP',
                'wallet_address' => '0x5B19A7Fc63bB4054f8eFF3dABF36Ed48fd912A5A',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            // 5. Akun Kepala Ruangan (Web3 Verifier Lapis 1)
            [
                'nip' => 'KRU-001',
                'nama_lengkap' => 'Ns. Ratna Wati, S.Kep (Karu)',
                'email' => 'karu@gmail.com',
                'password' => $defaultPassword,
                'role' => 'Kepala Ruangan',
                'wallet_address' => '0xEc2368552024DE129fbD6Bc44e5278139F077dD6', // Contoh dummy wallet Ethereum
                'created_at' => $now,
                'updated_at' => $now,
            ],
            // 6. Akun Kepala Rekam Medis (Web3 Verifier Lapis 2)
            [
                'nip' => 'KRM-001',
                'nama_lengkap' => 'Hj. Lina Marlina, A.Md.PK',
                'email' => 'krm@gmail.com',
                'password' => $defaultPassword,
                'role' => 'Kepala Rekam Medis',
                'wallet_address' => '0x7bFd91D9563a47C548fCbcF6a10F28a58Fd8a37D', // Contoh dummy wallet Ethereum
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('users')->insert($users);
    }
}