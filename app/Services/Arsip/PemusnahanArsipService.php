<?php

namespace App\Services\Arsip;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\PemusnahanArsip;
use App\Models\ResumeMedis;
use App\Models\User;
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
     * 2. Laravel memvalidasi role dan wallet Kepala Rekam Medis.
     * 3. Laravel menyimpan tx hash, alasan, waktu, dan wallet KRM.
     * 4. Laravel mengubah cache status_blockchain menjadi destroyed.
     * 5. Laravel mengosongkan isi klinis CPPT dan Resume Medis di MySQL.
     * 6. Laravel melakukan unpin seluruh CID dokumen dari Pinata.
     */
    public function simpanPemusnahanSetelahBlockchain(
        Pendaftaran $pendaftaran,
        User $krm,
        string $txHashPemusnahan,
        string $walletKrm,
        string $alasan
    ): array {
        $this->pastikanUserAdalahKrm($krm);
        $this->pastikanWalletKrmSesuai($krm, $walletKrm);
        $this->pastikanFormatTxHashValid($txHashPemusnahan);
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

            $updated = DB::table('rekam_medis_blockchains')
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->whereNull('deleted_at')
                ->update([
                    'status_blockchain' => 'destroyed',
                    'updated_at' => now(),
                ]);

            if ($updated < 1) {
                throw new RuntimeException('Data blockchain lokal untuk pendaftaran ini tidak ditemukan.');
            }

            $this->kosongkanIsiKlinisPendaftaran($pendaftaran->id_pendaftaran);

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
     *
     * Method ini tidak mengulang pemusnahan blockchain dan tidak mengosongkan
     * data klinis lagi. Hanya mengulang pelepasan CID dari Pinata.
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

    private function pastikanUserAdalahKrm(User $user): void
    {
        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            throw new RuntimeException('Akses ditolak. Pemusnahan arsip hanya dapat dilakukan oleh Kepala Rekam Medis.');
        }
    }

    private function pastikanWalletKrmSesuai(User $krm, string $walletKrm): void
    {
        if (empty($walletKrm)) {
            throw new RuntimeException('Wallet Kepala Rekam Medis wajib dikirim.');
        }

        if (empty($krm->wallet_address)) {
            throw new RuntimeException('Akun Kepala Rekam Medis belum memiliki wallet address terdaftar.');
        }

        if (strtolower($walletKrm) !== strtolower($krm->wallet_address)) {
            throw new RuntimeException('Wallet MetaMask tidak sesuai dengan akun Kepala Rekam Medis.');
        }
    }

    private function pastikanFormatTxHashValid(string $txHash): void
    {
        if (!preg_match('/^0x[a-fA-F0-9]{64}$/', $txHash)) {
            throw new RuntimeException('Format transaction hash pemusnahan tidak valid.');
        }
    }

    /**
     * Mengecek cache status blockchain di MySQL.
     *
     * Normalnya status lokal sebelum service ini berjalan adalah finalized.
     * Status destroyed tetap diizinkan untuk mengantisipasi kasus transaksi
     * blockchain sudah berhasil, tetapi sinkronisasi database sempat gagal.
     */
    private function pastikanBolehDimusnahkan(int $idPendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain === null) {
            throw new RuntimeException('Data blockchain lokal untuk arsip ini tidak ditemukan.');
        }

        if (!in_array($statusBlockchain, ['finalized', 'destroyed'], true)) {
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
     * Mengosongkan isi klinis rekam medis pada database relasional.
     *
     * Metadata audit tidak dihapus:
     * - ID pendaftaran
     * - CID IPFS
     * - tx hash
     * - wallet address
     * - waktu validasi
     * - relasi koreksi
     */
    private function kosongkanIsiKlinisPendaftaran(int $idPendaftaran): void
    {
        $this->kosongkanIsiKlinisCppt($idPendaftaran);
        $this->kosongkanIsiKlinisResumeMedis($idPendaftaran);
    }

    private function kosongkanIsiKlinisCppt(int $idPendaftaran): void
    {
        Cppt::query()
            ->where('id_pendaftaran', $idPendaftaran)
            ->update([
                'subjektif' => null,
                'objektif' => null,
                'asesmen' => null,
                'plan' => null,
                'instruksi' => null,
                'updated_at' => now(),
            ]);
    }

    private function kosongkanIsiKlinisResumeMedis(int $idPendaftaran): void
    {
        $resumes = ResumeMedis::query()
            ->where('id_pendaftaran', $idPendaftaran)
            ->get();

        foreach ($resumes as $resume) {
            if (method_exists($resume, 'diagnosis')) {
                $resume->diagnosis()->detach();
            }

            if (method_exists($resume, 'tindakan')) {
                $resume->tindakan()->detach();
            }

            $resume->update([
                'indikasi_dirawat' => null,
                'diagnosa_masuk' => null,
                'ringkasan_riwayat_penyakit' => null,
                'pemeriksaan_fisik' => null,
                'lab_usg_ekg_ctg' => null,
                'alergi' => null,
                'diet' => null,
                'instruksi_edukasi' => null,
                'terapi_selama_dirawat' => null,
                'cara_pulang' => null,
                'updated_at' => now(),
            ]);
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
     * Jika sebagian CID gagal dilepas, pemusnahan tetap tercatat.
     * Status is_unpinned_from_pinata akan tetap false agar dapat diulang
     * melalui method ulangUnpin().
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
            return false;
        }

        try {
            $response = Http::withHeaders([
                'pinata_api_key' => $apiKey,
                'pinata_secret_api_key' => $apiSecret,
            ])
                ->acceptJson()
                ->timeout(15)
                ->delete('https://api.pinata.cloud/pinning/unpin/' . $cid);

            return $response->successful() || $response->status() === 404;
        } catch (\Throwable) {
            return false;
        }
    }
}