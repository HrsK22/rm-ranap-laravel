<?php

namespace App\DTOs\Verifikasi;

use App\Http\Requests\Verifikasi\StoreVerifikasiRequest;

class VerifikasiRekamMedisDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,
        public readonly string $tahap,
        public readonly string $tx_hash,
        public readonly string $wallet
    ) {}

    public static function fromRequest(StoreVerifikasiRequest $request): self
    {
        return new self(
            id_pendaftaran: $request->route('pendaftaran')->id_pendaftaran,
            tahap: $request->validated('tahap'),
            tx_hash: $request->validated('tx_hash'),
            wallet: $request->validated('wallet')
        );
    }
}