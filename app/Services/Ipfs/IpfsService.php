<?php

namespace App\Services\Ipfs;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IpfsService
{
    private string $apiKey;
    private string $apiSecret;
    private string $baseUrl = 'https://api.pinata.cloud';

    public function __construct()
    {
        $this->apiKey = (string) config(
            'services.pinata.api_key',
            ''
        );

        $this->apiSecret = (string) config(
            'services.pinata.api_secret',
            ''
        );

        if (
            $this->apiKey === ''
            || $this->apiSecret === ''
        ) {
            throw new RuntimeException(
                'Konfigurasi PINATA_API_KEY atau '
                . 'PINATA_SECRET_API_KEY belum tersedia.'
            );
        }
    }

    /**
     * Mengunggah payload JSON ke IPFS melalui Pinata.
     *
     * Method ini menerima payload dokumen yang sudah dibentuk
     * oleh service payload, kemudian mengembalikan CID IPFS.
     */
    public function uploadJson(
        array $data,
        string $namaFile
    ): string {
        $payload = [
            'pinataOptions' => [
                /*
                 * CID versi 1 umumnya menggunakan awalan
                 * "bafy" atau "bafk".
                 */
                'cidVersion' => 1,
            ],

            'pinataMetadata' => [
                'name' => $namaFile,

                'keyvalues' => [
                    'jenis' => 'Rekam_Medis',
                    'timestamp' => now()
                        ->toIso8601String(),
                ],
            ],

            'pinataContent' => $data,
        ];

        $response = $this->pinataRequest()
            ->post(
                "{$this->baseUrl}/pinning/pinJSONToIPFS",
                $payload
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Gagal mengunggah dokumen ke IPFS Pinata: '
                . $response->body()
            );
        }

        $cid = $response->json('IpfsHash');

        if (
            !is_string($cid)
            || trim($cid) === ''
        ) {
            throw new RuntimeException(
                'Pinata tidak mengembalikan CID IPFS.'
            );
        }

        return trim($cid);
    }

    /**
     * Melepas pin CID dari akun Pinata.
     *
     * Digunakan untuk membersihkan upload sementara ketika:
     * - transaksi MetaMask dibatalkan; atau
     * - transaksi blockchain gagal/revert.
     *
     * Method ini tidak boleh dipanggil setelah transaksi
     * blockchain berhasil mencatat CID.
     */
    public function unpin(string $cid): void
    {
        $cid = trim($cid);

        if ($cid === '') {
            throw new RuntimeException(
                'CID IPFS wajib tersedia untuk proses unpin.'
            );
        }

        $response = $this->pinataRequest()
            ->delete(
                "{$this->baseUrl}/pinning/unpin/"
                . rawurlencode($cid)
            );

        /*
         * Status 404 dianggap selesai karena CID tersebut
         * sudah tidak dipin pada akun Pinata.
         *
         * Hal ini membuat proses cleanup bersifat idempotent:
         * pemanggilan unpin kedua tidak merusak alur.
         */
        if (
            $response->successful()
            || $response->status() === 404
        ) {
            return;
        }

        throw new RuntimeException(
            'Gagal melakukan unpin CID dari Pinata: '
            . $response->body()
        );
    }

    /**
     * Membentuk HTTP client Pinata yang digunakan bersama
     * oleh proses upload dan unpin.
     */
    private function pinataRequest(): PendingRequest
    {
        return Http::timeout(30)
            ->acceptJson()
            ->withHeaders([
                'pinata_api_key' => $this->apiKey,
                'pinata_secret_api_key' =>
                    $this->apiSecret,
                'Content-Type' => 'application/json',
            ]);
    }
}