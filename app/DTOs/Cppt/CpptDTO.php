<?php

namespace App\DTOs\Cppt;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CpptDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,
        public readonly int $id_user,
        public readonly string $waktu_catatan,
        public readonly ?string $subjektif = null,
        public readonly ?string $objektif = null,
        public readonly ?string $asesmen = null,
        public readonly ?string $plan = null,
        public readonly ?string $instruksi = null
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            id_pendaftaran: $request->validated('id_pendaftaran') ?? $request->route('pendaftaran')->id_pendaftaran,
            id_user: Auth::id(), // Ambil ID user yang sedang login (Perawat)
            waktu_catatan: $request->validated('waktu_catatan'),
            subjektif: $request->validated('subjektif'),
            objektif: $request->validated('objektif'),
            asesmen: $request->validated('asesmen'),
            plan: $request->validated('plan'),
            instruksi: $request->validated('instruksi')
        );
    }
}