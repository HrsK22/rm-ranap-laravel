<?php

namespace App\Services\Pengguna;

use App\Models\User;
use App\DTOs\Pengguna\PenggunaDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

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
                    $query->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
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
            'password' => Hash::make($dto->password), // Enkripsi password
            'role' => $dto->role,
            'wallet_address' => $dto->wallet_address,
        ]);
    }

    public function update(User $user, PenggunaDTO $dto): bool
    {
        $data = [
            'nip' => $dto->nip,
            'nama_lengkap' => $dto->nama_lengkap,
            'email' => $dto->email,
            'role' => $dto->role,
            'wallet_address' => $dto->wallet_address,
        ];

        // Update password hanya jika diisi
        if (!empty($dto->password)) {
            $data['password'] = Hash::make($dto->password);
        }

        return $user->update($data);
    }

    public function delete(User $user): bool
    {
        return $user->delete();
    }
}