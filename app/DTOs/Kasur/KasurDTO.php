<?php

namespace App\DTOs\Kasur;

use Illuminate\Http\Request;

readonly class KasurDTO
{
    public function __construct(
        public string $nomor_kasur,
        public int $id_ruangan,
        public string $status,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            nomor_kasur: $request->validated('nomor_kasur'),
            id_ruangan: (int) $request->validated('id_ruangan'),
            status: $request->validated('status'),
        );
    }
}