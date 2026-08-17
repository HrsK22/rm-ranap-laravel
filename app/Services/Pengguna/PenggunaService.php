<?php

namespace App\Services\Pengguna;

use App\DTOs\Pengguna\PenggunaDTO;
use App\Models\PengajuanWallet;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PenggunaService
{
    public function getAllPaginated(
        int $perPage = 10,
        ?string $search = null,
        ?string $role = null
    ): LengthAwarePaginator {
        return User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where(
                        'nama_lengkap',
                        'like',
                        "%{$search}%"
                    )
                        ->orWhere(
                            'nip',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'email',
                            'like',
                            "%{$search}%"
                        );
                });
            })
            ->when($role, function ($query, $role) {
                $query->where('role', $role);
            })
            ->orderBy('nama_lengkap', 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(PenggunaDTO $dto): User
    {
        return User::create([
            'nip' => $dto->nip,
            'nama_lengkap' => $dto->nama_lengkap,
            'email' => $dto->email,
            'password' => Hash::make($dto->password),
            'role' => $dto->role,
        ]);
    }

    public function update(
        User $user,
        PenggunaDTO $dto
    ): bool {
        /*
        |--------------------------------------------------------------------------
        | Proteksi perubahan role Kepala Ruangan
        |--------------------------------------------------------------------------
        |
        | Kepala Ruangan tetap boleh mengubah NIP, nama, email, dan password.
        |
        | Tetapi jika role akan diubah ke role lain:
        | - wallet aktif harus sudah dicabut terlebih dahulu;
        | - tidak boleh ada pengajuan wallet yang masih pending.
        |
        */

        if (
            $user->getRawRole() === 'Kepala Ruangan'
            && $dto->role !== 'Kepala Ruangan'
        ) {
            $this->ensureWalletCanBeReleased(
                $user,
                action: 'mengubah role'
            );
        }

        $data = [
            'nip' => $dto->nip,
            'nama_lengkap' => $dto->nama_lengkap,
            'email' => $dto->email,
            'role' => $dto->role,
        ];

        if (!empty($dto->password)) {
            $data['password'] = Hash::make(
                $dto->password
            );
        }

        return $user->update($data);
    }

    public function delete(User $user): bool
    {
        /*
        |--------------------------------------------------------------------------
        | Proteksi penghapusan Kepala Ruangan
        |--------------------------------------------------------------------------
        |
        | Akun Kepala Ruangan tidak boleh dihapus jika:
        | - masih mempunyai wallet aktif; atau
        | - masih mempunyai pengajuan wallet pending.
        |
        */

        if (
            $user->getRawRole() === 'Kepala Ruangan'
        ) {
            $this->ensureWalletCanBeReleased(
                $user,
                action: 'menghapus akun'
            );
        }

        return $user->delete();
    }

    private function ensureWalletCanBeReleased(
        User $user,
        string $action
    ): void {
        /*
        |--------------------------------------------------------------------------
        | 1. Wallet aktif
        |--------------------------------------------------------------------------
        */

        if (!empty($user->wallet_address)) {
            throw ValidationException::withMessages([
                'wallet' =>
                    "Tidak dapat {$action} Kepala Ruangan karena wallet masih aktif. Cabut otorisasi wallet terlebih dahulu melalui menu Otorisasi Wallet.",
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Pengajuan wallet pending
        |--------------------------------------------------------------------------
        */

        $hasPendingWallet = PengajuanWallet::query()
            ->where(
                'id_user',
                $user->id_user
            )
            ->where(
                'status',
                'pending'
            )
            ->exists();

        if ($hasPendingWallet) {
            throw ValidationException::withMessages([
                'wallet' =>
                    "Tidak dapat {$action} Kepala Ruangan karena masih terdapat pengajuan wallet yang menunggu persetujuan. Selesaikan pengajuan tersebut terlebih dahulu.",
            ]);
        }
    }
}