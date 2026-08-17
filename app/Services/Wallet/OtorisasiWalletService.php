<?php

namespace App\Services\Wallet;

use App\Models\PengajuanWallet;
use App\Models\User;
use App\Services\Blockchain\WalletAuthorizationVerifierService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OtorisasiWalletService
{
    public function __construct(
        private readonly WalletAuthorizationVerifierService $blockchainVerifier
    ) {}

    public function reject(
        PengajuanWallet $pengajuan,
        User $admin
    ): void {
        DB::transaction(function () use ($pengajuan, $admin) {
            $pengajuan = PengajuanWallet::query()
                ->lockForUpdate()
                ->findOrFail(
                    $pengajuan->id_pengajuan_wallet
                );

            if ($pengajuan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'wallet' =>
                        'Pengajuan wallet ini sudah tidak berstatus pending.',
                ]);
            }

            $pengajuan->update([
                'status' => 'rejected',
                'processed_by' => $admin->id_user,
                'processed_at' => now(),
                'tx_hash' => null,
            ]);
        });
    }

    public function approve(
        PengajuanWallet $pengajuan,
        User $admin,
        string $txHash
    ): void {
        /*
        |--------------------------------------------------------------------------
        | 1. Ambil keadaan pengajuan sebelum verifikasi blockchain
        |--------------------------------------------------------------------------
        |
        | Jangan membuka transaksi database selama request RPC berlangsung.
        |
        */

        $pengajuan->refresh();
        $pengajuan->load('user');

        if ($pengajuan->status !== 'pending') {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Pengajuan wallet ini sudah tidak berstatus pending.',
            ]);
        }

        $karu = $pengajuan->user;

        if (!$karu) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Pengguna pada pengajuan wallet tidak ditemukan.',
            ]);
        }

        if ($karu->getRawRole() !== 'Kepala Ruangan') {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Pengajuan wallet hanya dapat diproses untuk Kepala Ruangan.',
            ]);
        }

        if (empty($admin->wallet_address)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Wallet Admin belum terdaftar pada sistem.',
            ]);
        }

        $this->validateConsistency(
            $pengajuan,
            $karu
        );

        /*
        |--------------------------------------------------------------------------
        | 2. Verifikasi transaksi langsung ke Sepolia
        |--------------------------------------------------------------------------
        |
        | Backend memastikan:
        | - transaksi ditemukan
        | - receipt sukses
        | - tujuan = contract RekamMedis
        | - pengirim = wallet Admin
        | - wallet Admin = owner contract
        | - fungsi dan parameter calldata sesuai
        | - state whitelist setelah transaksi sesuai
        |
        */

        $this->blockchainVerifier->verifyApproval(
            txHash: $txHash,
            jenis: $pengajuan->jenis,
            walletLama: $pengajuan->wallet_lama,
            walletBaru: $pengajuan->wallet_baru,
            adminWallet: $admin->wallet_address
        );

        /*
        |--------------------------------------------------------------------------
        | 3. Setelah blockchain valid, baru commit MySQL
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $pengajuan,
            $admin,
            $txHash
        ) {
            $lockedPengajuan = PengajuanWallet::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail(
                    $pengajuan->id_pengajuan_wallet
                );

            if ($lockedPengajuan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'wallet' =>
                        'Pengajuan wallet sudah diproses oleh permintaan lain.',
                ]);
            }

            $karu = $lockedPengajuan->user;

            if (!$karu) {
                throw ValidationException::withMessages([
                    'wallet' =>
                        'Pengguna pada pengajuan wallet tidak ditemukan.',
                ]);
            }

            /*
             * Cek ulang kondisi MySQL setelah lock.
             */
            $this->validateConsistency(
                $lockedPengajuan,
                $karu
            );

            /*
             * Wallet baru baru menjadi wallet aktif
             * setelah transaksi blockchain terverifikasi.
             */
            $karu->update([
                'wallet_address' =>
                    $lockedPengajuan->wallet_baru,
            ]);

            $lockedPengajuan->update([
                'status' => 'success',
                'processed_by' => $admin->id_user,
                'processed_at' => now(),
                'tx_hash' => $txHash,
            ]);
        });
    }

    public function revoke(
        User $karu,
        User $admin,
        string $txHash
    ): void {
        /*
        |--------------------------------------------------------------------------
        | 1. Ambil keadaan MySQL sebelum verifikasi blockchain
        |--------------------------------------------------------------------------
        |
        | Wallet aktif disimpan terlebih dahulu sebagai referensi transaksi.
        | Jangan menahan DB transaction selama request RPC ke Sepolia.
        |
        */

        $karu->refresh();

        $this->validateRevokeConsistency(
            $karu
        );

        if (empty($admin->wallet_address)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Wallet Admin belum terdaftar pada sistem.',
            ]);
        }

        $walletLama = $karu->wallet_address;

        /*
        |--------------------------------------------------------------------------
        | 2. Verifikasi transaksi revokeFinalizer() di Sepolia
        |--------------------------------------------------------------------------
        |
        | Backend memastikan:
        | - transaksi ditemukan
        | - receipt sukses
        | - tujuan = contract RekamMedis
        | - pengirim = wallet Admin
        | - wallet Admin = owner contract
        | - fungsi = revokeFinalizer(address)
        | - parameter = wallet aktif Karu
        | - state akhir wallet = unauthorized
        |
        */

        $this->blockchainVerifier->verifyRevoke(
            txHash: $txHash,
            walletLama: $walletLama,
            adminWallet: $admin->wallet_address
        );

        /*
        |--------------------------------------------------------------------------
        | 3. Setelah blockchain valid, baru commit MySQL
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $karu,
            $admin,
            $txHash,
            $walletLama
        ) {
            /*
             * Lock row Karu untuk memastikan wallet belum berubah
             * selama proses verifikasi blockchain berlangsung.
             */
            $lockedKaru = User::query()
                ->lockForUpdate()
                ->findOrFail(
                    $karu->id_user
                );

            $this->validateRevokeConsistency(
                $lockedKaru
            );

            /*
             * Wallet aktif harus masih sama dengan wallet
             * yang baru saja direvoke pada blockchain.
             */
            if (
                strtolower(
                    (string) $lockedKaru->wallet_address
                )
                !== strtolower($walletLama)
            ) {
                throw ValidationException::withMessages([
                    'wallet' =>
                        'Wallet aktif Kepala Ruangan sudah berubah selama proses pencabutan.',
                ]);
            }

            /*
             * Simpan histori revoke setelah transaksi
             * blockchain benar-benar terverifikasi.
             */
            PengajuanWallet::query()->create([
                'id_user' =>
                    $lockedKaru->id_user,

                'jenis' =>
                    'revoke',

                'wallet_lama' =>
                    $walletLama,

                'wallet_baru' =>
                    null,

                'status' =>
                    'success',

                'processed_by' =>
                    $admin->id_user,

                'processed_at' =>
                    now(),

                'tx_hash' =>
                    $txHash,
            ]);

            /*
             * Wallet Karu tidak lagi aktif pada aplikasi
             * setelah revoke berhasil di blockchain.
             */
            $lockedKaru->update([
                'wallet_address' => null,
            ]);
        });
    }

    private function validateConsistency(
        PengajuanWallet $pengajuan,
        User $karu
    ): void {
        if (
            !in_array(
                $pengajuan->jenis,
                ['authorize', 'replace'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Jenis pengajuan wallet tidak valid untuk proses persetujuan.',
            ]);
        }

        if (empty($pengajuan->wallet_baru)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Wallet baru pada pengajuan tidak tersedia.',
            ]);
        }

        if ($pengajuan->jenis === 'authorize') {
            if ($pengajuan->wallet_lama !== null) {
                throw ValidationException::withMessages([
                    'wallet' =>
                        'Pengajuan otorisasi baru tidak boleh memiliki wallet lama.',
                ]);
            }

            if ($karu->wallet_address !== null) {
                throw ValidationException::withMessages([
                    'wallet' =>
                        'Kepala Ruangan sudah memiliki wallet aktif.',
                ]);
            }

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Replace
        |--------------------------------------------------------------------------
        */

        if (empty($pengajuan->wallet_lama)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Wallet lama tidak tersedia untuk proses penggantian.',
            ]);
        }

        if (empty($karu->wallet_address)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Kepala Ruangan tidak memiliki wallet aktif untuk diganti.',
            ]);
        }

        if (
            strtolower($karu->wallet_address)
            !== strtolower($pengajuan->wallet_lama)
        ) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Wallet aktif Kepala Ruangan sudah tidak sesuai dengan wallet lama pada pengajuan.',
            ]);
        }

        if (
            strtolower($pengajuan->wallet_lama)
            === strtolower($pengajuan->wallet_baru)
        ) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Wallet lama dan wallet baru tidak boleh sama.',
            ]);
        }
    }

    private function validateRevokeConsistency(
        User $karu
    ): void {
        if ($karu->getRawRole() !== 'Kepala Ruangan') {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Pencabutan otorisasi wallet hanya dapat dilakukan untuk Kepala Ruangan.',
            ]);
        }

        if (empty($karu->wallet_address)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Kepala Ruangan tidak memiliki wallet aktif untuk dicabut.',
            ]);
        }

        /*
         * Revoke tidak boleh berjalan ketika masih ada
         * pengajuan authorize/replace yang belum diselesaikan.
         */
        $hasPendingRequest = PengajuanWallet::query()
            ->where(
                'id_user',
                $karu->id_user
            )
            ->where(
                'status',
                'pending'
            )
            ->exists();

        if ($hasPendingRequest) {
            throw ValidationException::withMessages([
                'wallet' =>
                    'Pengajuan wallet yang masih menunggu persetujuan harus diselesaikan sebelum otorisasi wallet dicabut.',
            ]);
        }
    }
}