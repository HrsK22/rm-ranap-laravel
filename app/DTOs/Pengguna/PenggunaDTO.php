<?php

namespace App\DTOs\Pengguna;

use Illuminate\Http\Request;

readonly class PenggunaDTO
{
    public function __construct(
        public string $nip,
        public string $nama_lengkap,
        public string $email,
        public ?string $password,
        public string $role,
        public ?string $wallet_address,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            nip: $request->validated('nip'),
            nama_lengkap: $request->validated('nama_lengkap'),
            email: $request->validated('email'),
            password: $request->validated('password'),
            role: $request->validated('role'),
            // Jika kosong/string kosong, ubah jadi null agar tidak memicu unique constraint pada string kosong
            wallet_address: $request->filled('wallet_address') ? $request->validated('wallet_address') : null,
        );
    }
}