<?php

namespace App\DTOs\Kelas;

use Illuminate\Http\Request;

readonly class KelasDTO
{
    public function __construct(
        public string $nama_kelas,
    ) {}

    /**
     * Memetakan data dari FormRequest (Store/Update) ke DTO
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            nama_kelas: $request->validated('nama_kelas'),
        );
    }
}