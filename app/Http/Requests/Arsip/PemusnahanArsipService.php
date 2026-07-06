<?php

namespace App\Services\Arsip;

use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Models\PemusnahanArsip;
use App\Models\ResumeMedis;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PemusnahanArsipService
{
    /**
     * Simpan data pemusnahan setelah transaksi musnahkanArsip()
     * di smart contract berhasil melalui MetaMask.
     */
    public function simpanPemusnahanSetelahBlockchain(
        Pendaftaran $pendaftaran,
        int $idKrm,
        string $txHashPemusnahan,
        string $walletKrm,
        string $alasan
    ): PemusnahanArsip {
        $this->pastikanArsipSiapDimusnahkan($pendaftaran);

        $this->ensureWalletMatchesUser(
            idUser: $idKrm,
            walletAddress: $walletKrm,
            required: true
        );

        $pemusnahanArsip = DB::transaction(function () use (
            $pendaftaran,
            $txHashPemusnahan,
            $walletKrm,
            $alasan
        ) {
            $now = Carbon::now();

            $pemusnahanArsip = PemusnahanArsip::create([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'tx_hash_pemusnahan' => $txHashPemusnahan,
                'wallet_krm' => $walletKrm,
                'waktu_pemusnahan' => $now,
                'alasan' => $alasan,
                'is_unpinned_from_pinata' => false,
                'unpinned_at' => null,
            ]);

            DB::table('rekam_medis_blockchains')
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->whereNull('deleted_at')
                ->update([
                    'status_blockchain' => 'destroyed',
                    'updated_at' => $now,
                ]);

            $this->kosongkanIsiKlinisPendaftaran($pendaftaran->id_pendaftaran);

            return $pemusnahanArsip;
        });

        $hasilUnpin = $this->unpinSemuaCidPendaftaran($pendaftaran->id_pendaftaran);

        if ($hasilUnpin['semua_berhasil']) {
            $pemusnahanArsip->update([
                'is_unpinned_from_pinata' => true,
                'unpinned_at' => now(),
            ]);
        }

        return $pemusnahanArsip->fresh();
    }

    /**
     * Digunakan jika pemusnahan sudah tercatat,
     * tetapi proses unpin dari Pinata belum berhasil sepenuhnya.
     */
    public function ulangUnpin(PemusnahanArsip $pemusnahanArsip): PemusnahanArsip
    {
        if ($pemusnahanArsip->is_unpinned_from_pinata) {
            return $pemusnahanArsip;
        }

        $hasilUnpin = $this->unpinSemuaCidPendaftaran($pemusnahanArsip->id_pendaftaran);

        if ($hasilUnpin['semua_berhasil']) {
            $pemusnahanArsip->update([
                'is_unpinned_from_pinata' => true,
                'unpinned_at' => now(),
            ]);
        }

        return $pemusnahanArsip->fresh();
    }

    /**
     * Memastikan arsip sudah final dan belum pernah dimusnahkan.
     */
    private function pastikanArsipSiapDimusnahkan(Pendaftaran $pendaftaran): void
    {
        $statusBlockchain = DB::table('rekam_medis_blockchains')
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->whereNull('deleted_at')
            ->value('status_blockchain');

        if ($statusBlockchain === null) {
            throw new RuntimeException('Data blockchain rekam medis belum tersedia.');
        }

        if ($statusBlockchain !== 'finalized') {
            throw new RuntimeException('Arsip hanya dapat dimusnahkan jika status rekam medis sudah finalized.');
        }

        $sudahDimusnahkan = PemusnahanArsip::where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->exists();

        if ($sudahDimusnahkan) {
            throw new RuntimeException('Arsip rekam medis ini sudah pernah dimusnahkan.');
        }
    }

    /**
     * Mengosongkan isi klinis rekam medis dari MySQL.
     *
     * Metadata audit tetap disimpan:
     * - id
     * - id_pendaftaran
     * - cid_ipfs
     * - tx_hash
     * - wallet address
     * - waktu verifikasi
     * - relasi koreksi
     */
    private function kosongkanIsiKlinisPendaftaran(int $idPendaftaran): void
    {
        $this->kosongkanIsiKlinisCppt($idPendaftaran);
        $this->kosongkanIsiKlinisResumeMedis($idPendaftaran);
    }

    private function kosongkanIsiKlinisCppt(int $idPendaftaran): void
    {
        Cppt::where('id_pendaftaran', $idPendaftaran)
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
        $resumes = ResumeMedis::where('id_pendaftaran', $idPendaftaran)->get();

        foreach ($resumes as $resume) {
            $resume->diagnosis()->detach();
            $resume->tindakan()->detach();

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
            ]);
        }
    }

    /**
     * Ambil seluruh CID IPFS yang terkait dengan pendaftaran.
     *
     * Yang diambil:
     * - semua CID CPPT, termasuk CPPT koreksi
     * - semua CID Resume Medis, termasuk Resume koreksi
     */
    private function ambilSemuaCidPendaftaran(int $idPendaftaran): array
    {
        $cidCppt = Cppt::where('id_pendaftaran', $idPendaftaran)
            ->whereNotNull('cid_ipfs')
            ->pluck('cid_ipfs')
            ->toArray();

        $cidResume = ResumeMedis::where('id_pendaftaran', $idPendaftaran)
            ->whereNotNull('cid_ipfs')
            ->pluck('cid_ipfs')
            ->toArray();

        return collect(array_merge($cidCppt, $cidResume))
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Unpin semua CID dari Pinata.
     *
     * Catatan:
     * - Jika CID sudah tidak ada di Pinata dan Pinata mengembalikan 404,
     *   dianggap berhasil secara sistem karena file memang sudah tidak terpinned.
     */
    private function unpinSemuaCidPendaftaran(int $idPendaftaran): array
    {
        $cids = $this->ambilSemuaCidPendaftaran($idPendaftaran);

        if (empty($cids)) {
            return [
                'semua_berhasil' => true,
                'hasil' => [],
            ];
        }

        $hasil = [];
        $semuaBerhasil = true;

        foreach ($cids as $cid) {
            $berhasil = $this->unpinCidDariPinata($cid);

            $hasil[] = [
                'cid_ipfs' => $cid,
                'berhasil' => $berhasil,
            ];

            if (!$berhasil) {
                $semuaBerhasil = false;
            }
        }

        return [
            'semua_berhasil' => $semuaBerhasil,
            'hasil' => $hasil,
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

        if ($response->successful()) {
            return true;
        }

        if ($response->status() === 404) {
            return true;
        }

        return false;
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
                throw new RuntimeException('Wallet address tidak sesuai dengan akun Kepala Rekam Medis.');
            }
        }
    }
}