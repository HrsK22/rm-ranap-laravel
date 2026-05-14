<?php

namespace App\Services\Ipfs;

use Illuminate\Support\Facades\Http;
use Exception;

class IpfsService
{
    private string $apiKey;
    private string $apiSecret;
    private string $baseUrl = 'https://api.pinata.cloud';

    public function __construct()
    {
        $this->apiKey = config('services.pinata.api_key');
        $this->apiSecret = config('services.pinata.api_secret');

        if (empty($this->apiKey) || empty($this->apiSecret)) {
            throw new Exception("Konfigurasi API Key atau Secret Pinata belum diatur di .env");
        }
    }

    /**
     * Mengunggah payload JSON ke IPFS melalui Pinata.
     *
     * @param array $data Payload data lengkap (Pasien, CPPT, Resume, dll) dalam bentuk array.
     * @param string $namaFile Nama referensi untuk file di dashboard Pinata.
     * @return string Mengembalikan nilai CID (Content Identifier) IPFS.
     * @throws Exception Jika gagal mengunggah ke Pinata.
     */
    public function uploadJson(array $data, string $namaFile): string
    {
        $payload = [
            'pinataOptions' => [
                'cidVersion' => 1 // Menggunakan CID versi 1 (lebih modern, format ba32)
            ],
            'pinataMetadata' => [
                'name' => $namaFile,
                'keyvalues' => [
                    'jenis' => 'Rekam_Medis',
                    'timestamp' => now()->toIso8601String()
                ]
            ],
            'pinataContent' => $data
        ];

        // Memanggil API Pinata (Endpoint: /pinning/pinJSONToIPFS)
        $response = Http::withHeaders([
            'pinata_api_key' => $this->apiKey,
            'pinata_secret_api_key' => $this->apiSecret,
            'Content-Type' => 'application/json'
        ])->post("{$this->baseUrl}/pinning/pinJSONToIPFS", $payload);

        if ($response->successful()) {
            $responseData = $response->json();
            return $responseData['IpfsHash']; // Ini adalah CID-nya
        }

        // Jika terjadi error, lemparkan exception agar bisa ditangkap oleh Controller
        throw new Exception('Gagal mengunggah ke IPFS Pinata: ' . $response->body());
    }
}