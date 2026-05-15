<?php

namespace App\DTOs\Verifikasi;

use Illuminate\Http\Request;

class VerifikasiRekamMedisDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,
        public readonly string $tahap,
        public readonly ?string $cid_ipfs,
        public readonly string $tx_hash,
        public readonly string $wallet
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            id_pendaftaran: $request->route('pendaftaran')->id_pendaftaran,
            tahap: $request->validated('tahap'),
            cid_ipfs: $request->validated('cid_ipfs'),
            tx_hash: $request->validated('tx_hash'),
            wallet: $request->validated('wallet')
        );
    }
}