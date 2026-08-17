<?php

namespace App\DTOs\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

readonly class PenggunaDTO
{
    public function __construct(
        public string $nip,
        public string $nama_lengkap,
        public string $email,
        public ?string $password,
        public string $role,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            nip: $request->validated('nip'),
            nama_lengkap: $request->validated('nama_lengkap'),
            email: $request->validated('email'),
            password: $request->validated('password'),
            role: $request->validated('role'),
        );
    }
}