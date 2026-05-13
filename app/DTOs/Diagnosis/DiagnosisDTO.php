<?php

namespace App\DTOs\Diagnosis;

use Illuminate\Http\Request;

readonly class DiagnosisDTO
{
    public function __construct(
        public string $kode,
        public string $nama_diagnosis,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            kode: strtoupper($request->validated('kode')), // Format kode jadi huruf besar semua
            nama_diagnosis: $request->validated('nama_diagnosis'),
        );
    }
}