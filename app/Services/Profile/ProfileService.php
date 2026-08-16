<?php

namespace App\Services\Profile;

use App\Models\PengajuanWallet;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public function update(User $user, array $data): bool
    {
        return DB::transaction(function () use ($user, $data) {
            /*
             * Data profil umum.
             * wallet_address tidak pernah langsung diperbarui
             * melalui halaman Profile.
             */
            $updateData = [
                'nama_lengkap' => $data['nama_lengkap'],
                'email' => $data['email'],
            ];

            if (!empty($data['password'])) {
                $updateData['password'] = Hash::make(
                    $data['password']
                );
            }

            $updated = $user->update($updateData);

            /*
             * Workflow wallet hanya berlaku untuk Kepala Ruangan.
             */
            if (
                $user->getRawRole() === 'Kepala Ruangan' &&
                !empty($data['wallet_address'])
            ) {
                $this->buatPengajuanWallet(
                    $user,
                    $data['wallet_address']
                );
            }

            return $updated;
        });
    }

    private function buatPengajuanWallet(
        User $user,
        string $walletBaru
    ): void {
        /*
         * Satu Kepala Ruangan hanya boleh memiliki
         * satu pengajuan wallet pending pada satu waktu.
         */
        $pengajuanPending = PengajuanWallet::query()
            ->where('id_user', $user->id_user)
            ->where('status', 'pending')
            ->exists();

        if ($pengajuanPending) {
            throw ValidationException::withMessages([
                'wallet_address' =>
                    'Masih terdapat pengajuan wallet yang menunggu diproses oleh Admin.',
            ]);
        }

        /*
         * Jika belum mempunyai wallet aktif:
         * authorize.
         *
         * Jika sudah mempunyai wallet aktif:
         * replace.
         */
        $jenis = $user->wallet_address === null
            ? 'authorize'
            : 'replace';

        PengajuanWallet::create([
            'id_user' => $user->id_user,
            'jenis' => $jenis,
            'wallet_lama' => $user->wallet_address,
            'wallet_baru' => $walletBaru,
            'status' => 'pending',
        ]);
    }
}