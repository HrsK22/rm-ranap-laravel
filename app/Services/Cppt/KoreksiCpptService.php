<?php

namespace App\Services\Cppt;

use App\DTOs\Cppt\CpptDTO;
use App\Models\Cppt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class KoreksiCpptService
{
    public function pastikanCpptSiapDikoreksi(Cppt $cppt): void
    {
        if (empty($cppt->cid_ipfs)) {
            throw new RuntimeException('CPPT belum memiliki CID IPFS sehingga belum dapat dikoreksi.');
        }

        if (empty($cppt->tx_hash)) {
            throw new RuntimeException('CPPT belum memiliki transaction hash submit sehingga belum dapat dikoreksi.');
        }

        if ($cppt->blockchain_cppt_index === null) {
            throw new RuntimeException('CPPT belum memiliki index blockchain sehingga belum dapat dikoreksi.');
        }

        if (!$cppt->isAktif()) {
            throw new RuntimeException('CPPT ini sudah tidak aktif karena sudah memiliki dokumen koreksi.');
        }

        $this->pastikanPendaftaranBelumFinal($cppt->id_pendaftaran);
    }

    public function buatDokumenKoreksiIpfs(Cppt $cpptAsal, CpptDTO $dto, User $user): array
    {
        $this->pastikanCpptSiapDikoreksi($cpptAsal);

        $this->ensureWalletMatchesUser(
            idUser: (int) $user->getKey(),
            walletAddress: $dto->wallet_address_perawat,
            required: true
        );

        $cpptAsal->loadMissing(['pendaftaran', 'pembuat']);

        $payload = [
            'jenis_dokumen' => 'CPPT_KOREKSI',
            'id_pendaftaran' => $cpptAsal->id_pendaftaran,
            'no_registrasi' => $cpptAsal->pendaftaran?->no_registrasi,

            'id_cppt_asal' => $cpptAsal->id_cppt,
            'cid_cppt_asal' => $cpptAsal->cid_ipfs,
            'blockchain_cppt_index_asal' => $cpptAsal->blockchain_cppt_index,

            'waktu_koreksi' => now()->toIso8601String(),

            'pengoreksi' => [
                'id_user' => $user->getKey(),
                'nama' => $user->nama ?? $user->name ?? null,
                'wallet_address' => $dto->wallet_address_perawat,
            ],

            'data_lama' => [
                'waktu_catatan' => $cpptAsal->waktu_catatan?->toDateTimeString(),
                'subjektif' => $cpptAsal->subjektif,
                'objektif' => $cpptAsal->objektif,
                'asesmen' => $cpptAsal->asesmen,
                'plan' => $cpptAsal->plan,
                'instruksi' => $cpptAsal->instruksi,
            ],

            'data_koreksi' => [
                'waktu_catatan' => $dto->waktu_catatan,
                'subjektif' => $dto->subjektif,
                'objektif' => $dto->objektif,
                'asesmen' => $dto->asesmen,
                'plan' => $dto->plan,
                'instruksi' => $dto->instruksi,
            ],
        ];

        $cidIpfs = $this->uploadJsonToPinata(
            $payload,
            'cppt-koreksi-' . $cpptAsal->id_pendaftaran . '-' . now()->format('YmdHis') . '.json'
        );

        return [
            'cid_ipfs' => $cidIpfs,
            'payload' => $payload,
        ];
    }

    public function simpanSetelahBlockchain(Cppt $cpptAsal, CpptDTO $dto, string $cidIpfs, string $txHash): Cppt
    {
        $this->pastikanCpptSiapDikoreksi($cpptAsal);

        $this->ensureWalletMatchesUser(
            idUser: $dto->id_user,
            walletAddress: $dto->wallet_address_perawat,
            required: true
        );

        return DB::transaction(function () use ($cpptAsal, $dto, $cidIpfs, $txHash) {
            $cpptKoreksi = Cppt::create([
                'id_pendaftaran' => $cpptAsal->id_pendaftaran,
                'id_user' => $dto->id_user,
                'waktu_catatan' => $dto->waktu_catatan,

                'subjektif' => $dto->subjektif,
                'objektif' => $dto->objektif,
                'asesmen' => $dto->asesmen,
                'plan' => $dto->plan,
                'instruksi' => $dto->instruksi,

                'is_koreksi' => true,
                'cppt_id_asal' => $cpptAsal->id_cppt,

                'cid_ipfs' => $cidIpfs,
                'tx_hash' => $txHash,
                'wallet_address_perawat' => $dto->wallet_address_perawat,
                'blockchain_cppt_index' => $dto->blockchain_cppt_index,

                // CPPT koreksi wajib diverifikasi ulang oleh DPJP.
                'verified_by' => null,
                'verified_at' => null,
                'is_verified_dpjp' => false,
                'wallet_address_dpjp' => null,
                'tx_hash_verif_dpjp' => null,
            ]);

            $this->resetValidasiKaruJikaSudahPending($cpptAsal->id_pendaftaran);

            return $cpptKoreksi;
        });
    }

    private function pastikanPendaftaranBelumFinal(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if (in_array($statusBlockchain, ['finalized', 'destroyed'], true)) {
            throw new RuntimeException('Dokumen sudah final atau sudah dimusnahkan, koreksi tidak dapat dilakukan.');
        }
    }

    private function resetValidasiKaruJikaSudahPending(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain !== 'pending_krm') {
            return;
        }

        DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->update([
                'status_blockchain' => 'active',
                'wallet_karu' => null,
                'tx_hash_karu' => null,
                'verified_at_karu' => null,
                'updated_at' => now(),
            ]);
    }

    private function ensureWalletMatchesUser(
        int $idUser,
        ?string $walletAddress,
        bool $required = true
    ): void {
        $user = User::findOrFail($idUser);

        if ($required && empty($walletAddress)) {
            throw new RuntimeException('Wallet address wajib dikirim.');
        }

        if ($required && empty($user->wallet_address)) {
            throw new RuntimeException('User belum memiliki wallet address terdaftar.');
        }

        if ($walletAddress && $user->wallet_address) {
            if (strtolower($walletAddress) !== strtolower($user->wallet_address)) {
                throw new RuntimeException('Wallet address tidak sesuai dengan akun Perawat.');
            }
        }
    }

    private function uploadJsonToPinata(array $payload, string $fileName): string
    {
        $apiKey = config('services.pinata.api_key');
        $apiSecret = config('services.pinata.api_secret');

        if (empty($apiKey) || empty($apiSecret)) {
            throw new RuntimeException('Konfigurasi PINATA_API_KEY atau PINATA_SECRET_API_KEY belum tersedia.');
        }

        $response = Http::withHeaders([
            'pinata_api_key' => $apiKey,
            'pinata_secret_api_key' => $apiSecret,
        ])
            ->acceptJson()
            ->post('https://api.pinata.cloud/pinning/pinJSONToIPFS', [
                'pinataMetadata' => [
                    'name' => $fileName,
                ],
                'pinataContent' => $payload,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Gagal upload dokumen koreksi CPPT ke Pinata: ' . $response->body()
            );
        }

        $cidIpfs = $response->json('IpfsHash');

        if (empty($cidIpfs)) {
            throw new RuntimeException('Gagal mendapatkan CID IPFS dari Pinata.');
        }

        return $cidIpfs;
    }
}