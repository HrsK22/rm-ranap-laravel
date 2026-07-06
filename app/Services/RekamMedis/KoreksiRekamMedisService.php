<?php

namespace App\Services\RekamMedis;

use App\Models\Cppt;
use App\Models\ResumeMedis;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class KoreksiRekamMedisService
{
    /**
     * Membuat dokumen JSON koreksi CPPT dan mengunggahnya ke IPFS melalui Pinata.
     *
     * Tahap ini belum menyimpan data koreksi ke MySQL.
     * Data MySQL disimpan setelah transaksi MetaMask berhasil.
     */
    public function buatDokumenKoreksiCppt(Cppt $cpptAsal, array $data, User $user): array
    {
        $this->pastikanBolehDikoreksi($cpptAsal->id_pendaftaran);

        if (!$cpptAsal->isAktif()) {
            throw new RuntimeException('CPPT asal sudah tidak aktif karena sudah memiliki koreksi.');
        }

        $payload = [
            'jenis_dokumen' => 'CPPT_KOREKSI',
            'id_pendaftaran' => $cpptAsal->id_pendaftaran,
            'no_registrasi' => optional($cpptAsal->pendaftaran)->no_registrasi,
            'id_cppt_asal' => $cpptAsal->id_cppt,
            'cid_cppt_asal' => $cpptAsal->cid_ipfs,
            'waktu_koreksi' => now()->toIso8601String(),

            'pengoreksi' => [
                'id_user' => $user->id_user,
                'nama' => $user->nama ?? $user->name ?? null,
                'wallet_address' => $data['wallet_address_perawat'] ?? null,
            ],

            'data_lama' => [
                'waktu_catatan' => optional($cpptAsal->waktu_catatan)->toDateTimeString(),
                'subjektif' => $cpptAsal->subjektif,
                'objektif' => $cpptAsal->objektif,
                'asesmen' => $cpptAsal->asesmen,
                'plan' => $cpptAsal->plan,
                'instruksi' => $cpptAsal->instruksi,
            ],

            'data_koreksi' => [
                'waktu_catatan' => $data['waktu_catatan'] ?? now()->toDateTimeString(),
                'subjektif' => $data['subjektif'] ?? null,
                'objektif' => $data['objektif'] ?? null,
                'asesmen' => $data['asesmen'] ?? null,
                'plan' => $data['plan'] ?? null,
                'instruksi' => $data['instruksi'] ?? null,
            ],
        ];

        $cidIpfs = $this->uploadJsonToPinata(
            $payload,
            'cppt-koreksi-' . $cpptAsal->id_pendaftaran . '-' . now()->format('YmdHis') . '.json'
        );

        return [
            'cid_ipfs' => $cidIpfs,
            'cppt_asal' => $cpptAsal,
            'payload' => $payload,
            'data_koreksi' => $payload['data_koreksi'],
        ];
    }

    /**
     * Menyimpan CPPT koreksi ke MySQL setelah transaksi koreksiCPPT()
     * di smart contract berhasil dan menghasilkan tx hash.
     */
    public function simpanKoreksiCpptSetelahBlockchain(
        Cppt $cpptAsal,
        array $data,
        User $user,
        string $cidIpfs,
        string $txHash,
        string $walletPerawat,
        ?int $blockchainCpptIndex = null
    ): Cppt {
        $this->pastikanBolehDikoreksi($cpptAsal->id_pendaftaran);

        if (!$cpptAsal->isAktif()) {
            throw new RuntimeException('CPPT asal sudah tidak aktif karena sudah memiliki koreksi.');
        }

        return DB::transaction(function () use (
            $cpptAsal,
            $data,
            $user,
            $cidIpfs,
            $txHash,
            $walletPerawat,
            $blockchainCpptIndex
        ) {
            return Cppt::create([
                'id_pendaftaran' => $cpptAsal->id_pendaftaran,
                'id_user' => $user->id_user,
                'waktu_catatan' => $data['waktu_catatan'] ?? now(),

                'subjektif' => $data['subjektif'] ?? null,
                'objektif' => $data['objektif'] ?? null,
                'asesmen' => $data['asesmen'] ?? null,
                'plan' => $data['plan'] ?? null,
                'instruksi' => $data['instruksi'] ?? null,

                'is_koreksi' => true,
                'cppt_id_asal' => $cpptAsal->id_cppt,

                'cid_ipfs' => $cidIpfs,
                'tx_hash' => $txHash,
                'wallet_address_perawat' => $walletPerawat,
                'blockchain_cppt_index' => $blockchainCpptIndex,

                // CPPT koreksi harus diverifikasi ulang oleh DPJP.
                'verified_by' => null,
                'verified_at' => null,
                'is_verified_dpjp' => false,
                'wallet_address_dpjp' => null,
                'tx_hash_verif_dpjp' => null,
            ]);
        });
    }

    /**
     * Membuat dokumen JSON koreksi Resume Medis dan mengunggahnya ke IPFS melalui Pinata.
     *
     * Tahap ini belum menyimpan data koreksi ke MySQL.
     * Data MySQL disimpan setelah transaksi MetaMask berhasil.
     */
    public function buatDokumenKoreksiResume(ResumeMedis $resumeAsal, array $data, User $user): array
    {
        $this->pastikanBolehDikoreksi($resumeAsal->id_pendaftaran);

        if (!$resumeAsal->isAktif()) {
            throw new RuntimeException('Resume Medis asal sudah tidak aktif karena sudah memiliki koreksi.');
        }

        $resumeAsal->loadMissing(['diagnosis', 'tindakan', 'pendaftaran']);

        $payload = [
            'jenis_dokumen' => 'RESUME_MEDIS_KOREKSI',
            'id_pendaftaran' => $resumeAsal->id_pendaftaran,
            'no_registrasi' => optional($resumeAsal->pendaftaran)->no_registrasi,
            'id_resume_asal' => $resumeAsal->id_resume,
            'cid_resume_asal' => $resumeAsal->cid_ipfs,
            'waktu_koreksi' => now()->toIso8601String(),

            'pengoreksi' => [
                'id_user' => $user->id_user,
                'nama' => $user->nama ?? $user->name ?? null,
                'wallet_address' => $data['wallet_address_dpjp'] ?? null,
            ],

            'data_lama' => [
                'indikasi_dirawat' => $resumeAsal->indikasi_dirawat,
                'diagnosa_masuk' => $resumeAsal->diagnosa_masuk,
                'ringkasan_riwayat_penyakit' => $resumeAsal->ringkasan_riwayat_penyakit,
                'pemeriksaan_fisik' => $resumeAsal->pemeriksaan_fisik,
                'lab_usg_ekg_ctg' => $resumeAsal->lab_usg_ekg_ctg,
                'alergi' => $resumeAsal->alergi,
                'diet' => $resumeAsal->diet,
                'instruksi_edukasi' => $resumeAsal->instruksi_edukasi,
                'terapi_selama_dirawat' => $resumeAsal->terapi_selama_dirawat,
                'cara_pulang' => $resumeAsal->cara_pulang,
                'diagnosis_ids' => $resumeAsal->diagnosis->pluck('id_diagnosis')->values()->all(),
                'tindakan_ids' => $resumeAsal->tindakan->pluck('id_tindakan')->values()->all(),
            ],

            'data_koreksi' => [
                'indikasi_dirawat' => $data['indikasi_dirawat'] ?? null,
                'diagnosa_masuk' => $data['diagnosa_masuk'] ?? null,
                'ringkasan_riwayat_penyakit' => $data['ringkasan_riwayat_penyakit'] ?? null,
                'pemeriksaan_fisik' => $data['pemeriksaan_fisik'] ?? null,
                'lab_usg_ekg_ctg' => $data['lab_usg_ekg_ctg'] ?? null,
                'alergi' => $data['alergi'] ?? null,
                'diet' => $data['diet'] ?? null,
                'instruksi_edukasi' => $data['instruksi_edukasi'] ?? null,
                'terapi_selama_dirawat' => $data['terapi_selama_dirawat'] ?? null,
                'cara_pulang' => $data['cara_pulang'] ?? null,
                'diagnosis_ids' => $data['diagnosis_ids'] ?? [],
                'tindakan_ids' => $data['tindakan_ids'] ?? [],
            ],
        ];

        $cidIpfs = $this->uploadJsonToPinata(
            $payload,
            'resume-koreksi-' . $resumeAsal->id_pendaftaran . '-' . now()->format('YmdHis') . '.json'
        );

        return [
            'cid_ipfs' => $cidIpfs,
            'resume_asal' => $resumeAsal,
            'payload' => $payload,
            'data_koreksi' => $payload['data_koreksi'],
        ];
    }

    /**
     * Menyimpan Resume Medis koreksi ke MySQL setelah transaksi koreksiResume()
     * di smart contract berhasil dan menghasilkan tx hash.
     */
    public function simpanKoreksiResumeSetelahBlockchain(
        ResumeMedis $resumeAsal,
        array $data,
        User $user,
        string $cidIpfs,
        string $txHash,
        string $walletDpjp
    ): ResumeMedis {
        $this->pastikanBolehDikoreksi($resumeAsal->id_pendaftaran);

        if (!$resumeAsal->isAktif()) {
            throw new RuntimeException('Resume Medis asal sudah tidak aktif karena sudah memiliki koreksi.');
        }

        return DB::transaction(function () use (
            $resumeAsal,
            $data,
            $user,
            $cidIpfs,
            $txHash,
            $walletDpjp
        ) {
            $resumeKoreksi = ResumeMedis::create([
                'id_pendaftaran' => $resumeAsal->id_pendaftaran,

                'indikasi_dirawat' => $data['indikasi_dirawat'] ?? null,
                'diagnosa_masuk' => $data['diagnosa_masuk'] ?? null,
                'ringkasan_riwayat_penyakit' => $data['ringkasan_riwayat_penyakit'] ?? null,
                'pemeriksaan_fisik' => $data['pemeriksaan_fisik'] ?? null,
                'lab_usg_ekg_ctg' => $data['lab_usg_ekg_ctg'] ?? null,
                'alergi' => $data['alergi'] ?? null,
                'diet' => $data['diet'] ?? null,
                'instruksi_edukasi' => $data['instruksi_edukasi'] ?? null,
                'terapi_selama_dirawat' => $data['terapi_selama_dirawat'] ?? null,
                'cara_pulang' => $data['cara_pulang'] ?? null,

                'is_koreksi' => true,
                'resume_id_asal' => $resumeAsal->id_resume,

                'verified_by_dpjp' => $user->id_user,
                'verified_at_dpjp' => now(),

                'cid_ipfs' => $cidIpfs,
                'tx_hash' => $txHash,
                'wallet_address_dpjp' => $walletDpjp,
            ]);

            $diagnosisIds = $data['diagnosis_ids'] ?? [];
            $tindakanIds = $data['tindakan_ids'] ?? [];

            $resumeKoreksi->diagnosis()->sync($diagnosisIds);
            $resumeKoreksi->tindakan()->sync($tindakanIds);

            return $resumeKoreksi;
        });
    }

    /**
     * Mengecek status cache blockchain di MySQL.
     * Sumber final tetap smart contract, tetapi cache ini dipakai agar Laravel
     * tidak membuat koreksi pada arsip yang sudah final atau dimusnahkan.
     */
    private function pastikanBolehDikoreksi(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if (in_array($statusBlockchain, ['finalized', 'destroyed'], true)) {
            throw new RuntimeException('Dokumen sudah final atau sudah dimusnahkan, koreksi tidak dapat dilakukan.');
        }
    }

    /**
     * Upload JSON ke Pinata.
     */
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
                'Gagal upload dokumen koreksi ke Pinata: ' . $response->body()
            );
        }

        $cidIpfs = $response->json('IpfsHash');

        if (empty($cidIpfs)) {
            throw new RuntimeException('Gagal mendapatkan CID IPFS dari Pinata.');
        }

        return $cidIpfs;
    }
}