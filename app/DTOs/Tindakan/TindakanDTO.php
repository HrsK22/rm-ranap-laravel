<?php

namespace App\DTOs\Tindakan;

use Illuminate\Http\Request;

readonly class TindakanDTO
{
    public function __construct(
        public string $kode,
        public string $nama_tindakan,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            kode: strtoupper($request->validated('kode')), // Standarisasi format kode
            nama_tindakan: $request->validated('nama_tindakan'),
        );
    }
}