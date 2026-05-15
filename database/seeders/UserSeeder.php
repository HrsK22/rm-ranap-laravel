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
                'wallet_address' => null,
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
                'wallet_address' => null,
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
                'wallet_address' => '0xf39Fd6e51aad88F6F4ce6aB8827279cffFb92266', // Contoh dummy wallet Ethereum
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
                'wallet_address' => '0x70997970C51812dc3A010C7d01b50e0d17dc79C8', // Contoh dummy wallet Ethereum
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('users')->insert($users);
    }
}