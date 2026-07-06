<?php

namespace App\DTOs\Cppt;

use App\Models\Cppt;
use Illuminate\Http\Request;
use InvalidArgumentException;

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

        // Penanda koreksi CPPT
        public readonly bool $is_koreksi = false,
        public readonly ?int $cppt_id_asal = null,

        // Data IPFS dan Blockchain
        public readonly ?string $cid_ipfs = null,
        public readonly ?string $tx_hash = null,
        public readonly ?string $wallet_address_perawat = null,
        public readonly ?int $blockchain_cppt_index = null,
    ) {}

    /**
     * Dipakai untuk CPPT baru.
     *
     * Route yang diharapkan:
     * - pendaftaran
     */
    public static function fromRequest(Request $request): self
    {
        $validated = self::validatedData($request);

        $pendaftaran = $request->route('pendaftaran');

        $idPendaftaran = $request->input('id_pendaftaran')
            ?? $pendaftaran?->id_pendaftaran;

        if (empty($idPendaftaran)) {
            throw new InvalidArgumentException('ID pendaftaran tidak ditemukan.');
        }

        $idUser = $request->input('id_user')
            ?? $request->user()?->getKey();

        if (empty($idUser)) {
            throw new InvalidArgumentException('ID user tidak ditemukan.');
        }

        return new self(
            id_pendaftaran: (int) $idPendaftaran,
            id_user: (int) $idUser,

            waktu_catatan: (string) data_get($validated, 'waktu_catatan'),

            subjektif: data_get($validated, 'subjektif'),
            objektif: data_get($validated, 'objektif'),
            asesmen: data_get($validated, 'asesmen'),
            plan: data_get($validated, 'plan'),
            instruksi: data_get($validated, 'instruksi'),

            is_koreksi: false,
            cppt_id_asal: null,

            cid_ipfs: $request->input('cid_ipfs'),
            tx_hash: $request->input('tx_hash'),
            wallet_address_perawat: $request->input('wallet_address_perawat'),

            blockchain_cppt_index: $request->filled('blockchain_cppt_index')
                ? (int) $request->input('blockchain_cppt_index')
                : null,
        );
    }

    /**
     * Dipakai untuk CPPT koreksi.
     *
     * CPPT asal tidak diambil dari input request agar tidak bisa dimanipulasi
     * oleh client. CPPT asal wajib berasal dari route model binding.
     */
    public static function fromKoreksiRequest(Request $request, Cppt $cpptAsal): self
    {
        $validated = self::validatedData($request);

        $idUser = $request->input('id_user')
            ?? $request->user()?->getKey();

        if (empty($idUser)) {
            throw new InvalidArgumentException('ID user tidak ditemukan.');
        }

        return new self(
            id_pendaftaran: (int) $cpptAsal->id_pendaftaran,
            id_user: (int) $idUser,

            waktu_catatan: (string) data_get($validated, 'waktu_catatan'),

            subjektif: data_get($validated, 'subjektif'),
            objektif: data_get($validated, 'objektif'),
            asesmen: data_get($validated, 'asesmen'),
            plan: data_get($validated, 'plan'),
            instruksi: data_get($validated, 'instruksi'),

            is_koreksi: true,
            cppt_id_asal: (int) $cpptAsal->id_cppt,

            cid_ipfs: $request->input('cid_ipfs'),
            tx_hash: $request->input('tx_hash'),
            wallet_address_perawat: $request->input('wallet_address_perawat'),

            blockchain_cppt_index: $request->filled('blockchain_cppt_index')
                ? (int) $request->input('blockchain_cppt_index')
                : null,
        );
    }

    public function toArray(): array
    {
        return [
            'id_pendaftaran' => $this->id_pendaftaran,
            'id_user' => $this->id_user,
            'waktu_catatan' => $this->waktu_catatan,

            'subjektif' => $this->subjektif,
            'objektif' => $this->objektif,
            'asesmen' => $this->asesmen,
            'plan' => $this->plan,
            'instruksi' => $this->instruksi,

            'is_koreksi' => $this->is_koreksi,
            'cppt_id_asal' => $this->cppt_id_asal,

            'cid_ipfs' => $this->cid_ipfs,
            'tx_hash' => $this->tx_hash,
            'wallet_address_perawat' => $this->wallet_address_perawat,
            'blockchain_cppt_index' => $this->blockchain_cppt_index,
        ];
    }

    private static function validatedData(Request $request): array
    {
        if (method_exists($request, 'validated')) {
            return $request->validated();
        }

        return $request->all();
    }
}