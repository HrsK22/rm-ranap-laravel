<?php

namespace App\Services\Arsip;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\PemusnahanArsip;
use App\Models\ResumeMedis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PemusnahanArsipService
{
    /**
     * Menyimpan riwayat pemusnahan setelah transaksi musnahkanArsip()
     * pada smart contract berhasil dieksekusi melalui MetaMask.
     *
     * Alur:
     * 1. Blockchain sudah berhasil mengubah status menjadi DESTROYED.
     * 2. Laravel menyimpan tx hash, alasan, waktu, dan wallet KRM.
     * 3. Laravel mengubah cache status_blockchain menjadi destroyed.
     * 4. Laravel melakukan unpin seluruh CID dokumen dari Pinata.
     */
    public function simpanPemusnahanSetelahBlockchain(
        Pendaftaran $pendaftaran,
        string $txHashPemusnahan,
        string $walletKrm,
        string $alasan
    ): array {
        $this->pastikanBolehDimusnahkan($pendaftaran->id_pendaftaran);
        $this->pastikanBelumPernahDimusnahkan($pendaftaran->id_pendaftaran);

        $pemusnahanArsip = DB::transaction(function () use (
            $pendaftaran,
            $txHashPemusnahan,
            $walletKrm,
            $alasan
        ) {
            $pemusnahan = PemusnahanArsip::create([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'tx_hash_pemusnahan' => $txHashPemusnahan,
                'wallet_krm' => $walletKrm,
                'waktu_pemusnahan' => now(),
                'alasan' => $alasan,
                'is_unpinned_from_pinata' => false,
                'unpinned_at' => null,
            ]);

            DB::table('rekam_medis_blockchains')
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->whereNull('deleted_at')
                ->update([
                    'status_blockchain' => 'destroyed',
                    'updated_at' => now(),
                ]);

            return $pemusnahan;
        });

        $hasilUnpin = $this->unpinSemuaCidPendaftaran($pendaftaran->id_pendaftaran);

        if (empty($hasilUnpin['failed_cids'])) {
            $pemusnahanArsip->update([
                'is_unpinned_from_pinata' => true,
                'unpinned_at' => now(),
            ]);
        }

        return [
            'pemusnahan_arsip' => $pemusnahanArsip->fresh(),
            'unpinned_cids' => $hasilUnpin['unpinned_cids'],
            'failed_cids' => $hasilUnpin['failed_cids'],
        ];
    }

    /**
     * Mengulang proses unpin apabila sebelumnya gagal sebagian.
     * Status pemusnahan tetap mengikuti smart contract.
     */
    public function ulangUnpin(PemusnahanArsip $pemusnahanArsip): array
    {
        $hasilUnpin = $this->unpinSemuaCidPendaftaran($pemusnahanArsip->id_pendaftaran);

        if (empty($hasilUnpin['failed_cids'])) {
            $pemusnahanArsip->update([
                'is_unpinned_from_pinata' => true,
                'unpinned_at' => now(),
            ]);
        }

        return [
            'pemusnahan_arsip' => $pemusnahanArsip->fresh(),
            'unpinned_cids' => $hasilUnpin['unpinned_cids'],
            'failed_cids' => $hasilUnpin['failed_cids'],
        ];
    }

    /**
     * Mengecek cache status blockchain di MySQL.
     * Sumber utama tetap smart contract, tetapi cache ini dipakai untuk mencegah
     * Laravel memproses pemusnahan pada arsip yang belum final.
     */
    private function pastikanBolehDimusnahkan(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain !== 'finalized') {
            throw new RuntimeException('Arsip hanya dapat dimusnahkan setelah berstatus final.');
        }
    }

    private function pastikanBelumPernahDimusnahkan(int $idPendaftaran): void
    {
        $sudahDimusnahkan = PemusnahanArsip::withTrashed()
            ->where('id_pendaftaran', $idPendaftaran)
            ->exists();

        if ($sudahDimusnahkan) {
            throw new RuntimeException('Arsip ini sudah pernah dimusnahkan.');
        }
    }

    /**
     * Mengambil seluruh CID IPFS yang berkaitan dengan satu pendaftaran.
     * Termasuk CPPT asli, CPPT koreksi, Resume asli, dan Resume koreksi.
     */
    private function ambilSemuaCidPendaftaran(int $idPendaftaran): array
    {
        $cpptCids = Cppt::query()
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNotNull('cid_ipfs')
            ->pluck('cid_ipfs')
            ->all();

        $resumeCids = ResumeMedis::query()
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNotNull('cid_ipfs')
            ->pluck('cid_ipfs')
            ->all();

        return array_values(array_unique(array_filter([
            ...$cpptCids,
            ...$resumeCids,
        ])));
    }

    /**
     * Melakukan unpin seluruh CID dari Pinata.
     *
     * Jika CID sudah tidak ditemukan di Pinata, status tersebut dianggap tidak gagal
     * karena secara fungsional dokumen sudah tidak lagi dipin oleh Pinata.
     */
    private function unpinSemuaCidPendaftaran(int $idPendaftaran): array
    {
        $cids = $this->ambilSemuaCidPendaftaran($idPendaftaran);

        $unpinnedCids = [];
        $failedCids = [];

        foreach ($cids as $cid) {
            $berhasil = $this->unpinCidDariPinata($cid);

            if ($berhasil) {
                $unpinnedCids[] = $cid;
            } else {
                $failedCids[] = $cid;
            }
        }

        return [
            'unpinned_cids' => $unpinnedCids,
            'failed_cids' => $failedCids,
        ];
    }

    private function unpinCidDariPinata(string $cid): bool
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
            ->delete('https://api.pinata.cloud/pinning/unpin/' . $cid);

        return $response->successful() || $response->status() === 404;
    }
}