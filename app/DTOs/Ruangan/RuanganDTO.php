<?php

namespace App\DTOs\Ruangan;

use Illuminate\Http\Request;

readonly class RuanganDTO
{
    public function __construct(
        public string $nama_ruangan,
        public int $id_kelas,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            nama_ruangan: $request->validated('nama_ruangan'),
            id_kelas: (int) $request->validated('id_kelas'),
        );
    }
}