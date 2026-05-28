<?php

namespace App\Services\Verifikasi;

use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;

class VerifikasiRekamMedisService
{
    /**
     * Mengambil daftar pasien untuk halaman verifikasi Karu / KRM.
     */
    public function getPaginatedList(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pendaftaran::with([
                'pasien',
                'dpjp',
                'rekamMedisBlockchain',
                'resumeMedis',
            ])
            ->where('status_perawatan', 'Pulang')
            ->has('resumeMedis')
            ->orderBy('tanggal_keluar', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_registrasi', 'like', "%{$search}%")
                    ->orWhereHas('pasien', function ($pq) use ($search) {
                        $pq->where('nama_lengkap', 'like', "%{$search}%");
                    });
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Merakit payload CPPT untuk dikirim ke IPFS.
     *
     * Catatan:
     * - Fungsi ini hanya membuat payload JSON.
     * - Proses upload ke Pinata/IPFS dilakukan oleh service/controller IPFS yang sudah Anda pakai.
     * - CID hasil upload nanti disimpan ke cppts.cid_ipfs.
     */
    public function generateCpptIpfs(
        Pendaftaran $pendaftaran,
        array $cpptData,
        ?string $walletAddressPerawat = null
    ): array {
        $pendaftaran->loadMissing([
            'pasien',
            'dpjp',
            'kasur.ruangan',
        ]);

        return [
            'jenis_dokumen' => 'CPPT',
            'versi' => '1.0',
            'generated_at' => Carbon::now()->toIso8601String(),

            'identitas_pasien' => [
                'no_rm' => $pendaftaran->pasien?->no_rm,
                'nik' => $pendaftaran->pasien?->nik,
                'nama_lengkap' => $pendaftaran->pasien?->nama_lengkap,
                'jenis_kelamin' => $pendaftaran->pasien?->jenis_kelamin,
                'tanggal_lahir' => $pendaftaran->pasien?->tanggal_lahir?->toDateString(),
            ],

            'informasi_pendaftaran' => [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'no_registrasi' => $pendaftaran->no_registrasi,
                'tanggal_masuk' => $pendaftaran->tanggal_masuk?->toIso8601String(),
                'tanggal_keluar' => $pendaftaran->tanggal_keluar?->toIso8601String(),
                'dpjp' => $pendaftaran->dpjp?->nama_lengkap,
                'ruangan' => $pendaftaran->kasur?->ruangan?->nama_ruangan,
                'nomor_kasur' => $pendaftaran->kasur?->nomor_kasur,
            ],

            'pembuat_cppt' => [
                'wallet_address_perawat' => $walletAddressPerawat,
            ],

            'cppt' => [
                'waktu_catatan' => isset($cpptData['waktu_catatan'])
                    ? Carbon::parse($cpptData['waktu_catatan'])->toIso8601String()
                    : null,

                'subjektif' => $cpptData['subjektif'] ?? null,
                'objektif' => $cpptData['objektif'] ?? null,
                'asesmen' => $cpptData['asesmen'] ?? null,
                'plan' => $cpptData['plan'] ?? null,
                'instruksi' => $cpptData['instruksi'] ?? null,
            ],
        ];
    }

    /**
     * Merakit payload Resume Medis untuk dikirim ke IPFS.
     *
     * Catatan:
     * - Resume Medis memiliki CID sendiri.
     * - CID hasil upload disimpan ke resume_mediss.cid_ipfs.
     * - Resume tidak digabung lagi dengan semua CPPT menjadi satu JSON besar.
     */
    public function generateResumeIpfs(
        Pendaftaran $pendaftaran,
        array $resumeData,
        array $diagnosis = [],
        array $tindakan = [],
        ?string $walletAddressDpjp = null
    ): array {
        $pendaftaran->loadMissing([
            'pasien',
            'dpjp',
            'kasur.ruangan',
        ]);

        return [
            'jenis_dokumen' => 'RESUME_MEDIS',
            'versi' => '1.0',
            'generated_at' => Carbon::now()->toIso8601String(),

            'identitas_pasien' => [
                'no_rm' => $pendaftaran->pasien?->no_rm,
                'nik' => $pendaftaran->pasien?->nik,
                'nama_lengkap' => $pendaftaran->pasien?->nama_lengkap,
                'jenis_kelamin' => $pendaftaran->pasien?->jenis_kelamin,
                'tanggal_lahir' => $pendaftaran->pasien?->tanggal_lahir?->toDateString(),
            ],

            'informasi_pendaftaran' => [
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'no_registrasi' => $pendaftaran->no_registrasi,
                'tanggal_masuk' => $pendaftaran->tanggal_masuk?->toIso8601String(),
                'tanggal_keluar' => $pendaftaran->tanggal_keluar?->toIso8601String(),
                'dpjp' => $pendaftaran->dpjp?->nama_lengkap,
                'ruangan' => $pendaftaran->kasur?->ruangan?->nama_ruangan,
                'nomor_kasur' => $pendaftaran->kasur?->nomor_kasur,
            ],

            'pembuat_resume' => [
                'wallet_address_dpjp' => $walletAddressDpjp,
            ],

            'resume_medis' => [
                'indikasi_dirawat' => $resumeData['indikasi_dirawat'] ?? null,
                'diagnosa_masuk' => $resumeData['diagnosa_masuk'] ?? null,
                'ringkasan_riwayat_penyakit' => $resumeData['ringkasan_riwayat_penyakit'] ?? null,
                'pemeriksaan_fisik' => $resumeData['pemeriksaan_fisik'] ?? null,
                'lab_usg_ekg_ctg' => $resumeData['lab_usg_ekg_ctg'] ?? null,
                'alergi' => $resumeData['alergi'] ?? null,
                'diet' => $resumeData['diet'] ?? null,
                'instruksi_edukasi' => $resumeData['instruksi_edukasi'] ?? null,
                'terapi_selama_dirawat' => $resumeData['terapi_selama_dirawat'] ?? null,
                'cara_pulang' => $resumeData['cara_pulang'] ?? null,

                'diagnosis_akhir' => $diagnosis,
                'tindakan_medis' => $tindakan,
            ],
        ];
    }

    /**
     * Menyimpan hasil transaksi validasi Karu / KRM ke database MySQL.
     *
     * Catatan:
     * - Tidak menyimpan CID IPFS lagi.
     * - Karu hanya mengubah status menjadi pending_krm.
     * - KRM mengubah status menjadi finalized.
     * - Sumber kebenaran tetap smart contract.
     */
    public function storeBlockchainData(VerifikasiRekamMedisDTO $dto): RekamMedisBlockchain
    {
        $rmb = RekamMedisBlockchain::firstOrNew([
            'id_pendaftaran' => $dto->id_pendaftaran,
        ]);

        if ($dto->tahap === 'karu') {
            if (! empty($rmb->tx_hash_karu)) {
                throw new \RuntimeException('Validasi Karu sudah pernah dilakukan.');
            }

            if (! empty($rmb->tx_hash_krm) || $rmb->status_blockchain === 'finalized') {
                throw new \RuntimeException('Dokumen sudah difinalisasi oleh Kepala Rekam Medis.');
            }

            $rmb->status_blockchain = 'pending_krm';
            $rmb->wallet_karu = $dto->wallet;
            $rmb->tx_hash_karu = $dto->tx_hash;
            $rmb->verified_at_karu = Carbon::now();
        }

        if ($dto->tahap === 'krm') {
            if (empty($rmb->tx_hash_karu)) {
                throw new \RuntimeException('Dokumen belum divalidasi oleh Kepala Ruangan.');
            }

            if (! empty($rmb->tx_hash_krm) || $rmb->status_blockchain === 'finalized') {
                throw new \RuntimeException('Finalisasi KRM sudah pernah dilakukan.');
            }

            $rmb->status_blockchain = 'finalized';
            $rmb->wallet_krm = $dto->wallet;
            $rmb->tx_hash_krm = $dto->tx_hash;
            $rmb->verified_at_krm = Carbon::now();
        }

        $rmb->save();

        return $rmb;
    }
}