<?php

namespace App\DTOs\Verifikasi;

use App\Http\Requests\Verifikasi\StoreVerifikasiRequest;
use InvalidArgumentException;

class VerifikasiRekamMedisDTO
{
    public function __construct(
        public readonly int $id_pendaftaran,
        public readonly string $tahap_verifikasi,
        public readonly int $verified_by,
        public readonly string $tx_hash,
        public readonly string $wallet_address,
    ) {}

    public static function fromRequest(
        StoreVerifikasiRequest $request
    ): self {
        $pendaftaran = $request->route('pendaftaran');

        $idPendaftaran = $pendaftaran?->id_pendaftaran;

        if (empty($idPendaftaran)) {
            throw new InvalidArgumentException(
                'ID pendaftaran tidak ditemukan.'
            );
        }

        $idVerifikator = $request->user()?->getKey();

        if (empty($idVerifikator)) {
            throw new InvalidArgumentException(
                'ID verifikator tidak ditemukan.'
            );
        }

        return new self(
            id_pendaftaran: (int) $idPendaftaran,

            tahap_verifikasi: (string) $request->validated('tahap'),

            verified_by: (int) $idVerifikator,

            tx_hash: (string) $request->validated('tx_hash'),

            wallet_address: (string) $request->validated('wallet'),
        );
    }

    public function toArray(): array
    {
        return [
            'id_pendaftaran' => $this->id_pendaftaran,
            'tahap_verifikasi' => $this->tahap_verifikasi,
            'verified_by' => $this->verified_by,
            'tx_hash' => $this->tx_hash,
            'wallet_address' => $this->wallet_address,
        ];
    }
}