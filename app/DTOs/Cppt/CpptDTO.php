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
        public readonly ?string $instruksi = null,

        // Data IPFS dan Blockchain
        public readonly ?string $cid_ipfs = null,
        public readonly ?string $tx_hash = null,
        public readonly ?string $wallet_address_perawat = null,
        public readonly ?int $blockchain_cppt_index = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            id_pendaftaran: $request->input('id_pendaftaran')
                ?? $request->route('pendaftaran')->id_pendaftaran,

            id_user: $request->input('id_user')
                ?? Auth::id(),

            waktu_catatan: $request->validated('waktu_catatan'),

            subjektif: $request->validated('subjektif'),
            objektif: $request->validated('objektif'),
            asesmen: $request->validated('asesmen'),
            plan: $request->validated('plan'),
            instruksi: $request->validated('instruksi'),

            cid_ipfs: $request->input('cid_ipfs'),
            tx_hash: $request->input('tx_hash'),
            wallet_address_perawat: $request->input('wallet_address_perawat'),

            blockchain_cppt_index: $request->filled('blockchain_cppt_index')
                ? (int) $request->input('blockchain_cppt_index')
                : null,
        );
    }
}