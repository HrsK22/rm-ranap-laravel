<?php

namespace App\Services\Verifikasi;

use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use RuntimeException;

class VerifikasiRekamMedisService
{
    /**
     * Mengambil daftar pasien untuk halaman verifikasi
     * Kepala Ruangan dan Kepala Rekam Medis.
     */
    public function getPaginatedList(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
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
                $q->where(
                    'no_registrasi',
                    'like',
                    "%{$search}%"
                )
                ->orWhereHas('pasien', function ($pq) use ($search) {
                    $pq->where(
                        'nama_lengkap',
                        'like',
                        "%{$search}%"
                    );
                });
            });
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Merakit payload Resume Medis untuk dikirim ke IPFS.
     *
     * Method ini masih dipertahankan sementara sampai
     * payload Resume Medis dipisahkan ke service khusus.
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
                'no_rm' =>
                    $pendaftaran->pasien?->no_rm,

                'nik' =>
                    $pendaftaran->pasien?->nik,

                'nama_lengkap' =>
                    $pendaftaran->pasien?->nama_lengkap,

                'jenis_kelamin' =>
                    $pendaftaran->pasien?->jenis_kelamin,

                'tanggal_lahir' =>
                    $pendaftaran->pasien?->tanggal_lahir
                        ?->toDateString(),
            ],

            'informasi_pendaftaran' => [
                'id_pendaftaran' =>
                    $pendaftaran->id_pendaftaran,

                'no_registrasi' =>
                    $pendaftaran->no_registrasi,

                'tanggal_masuk' =>
                    $pendaftaran->tanggal_masuk
                        ?->toIso8601String(),

                'tanggal_keluar' =>
                    $pendaftaran->tanggal_keluar
                        ?->toIso8601String(),

                'dpjp' =>
                    $pendaftaran->dpjp?->nama_lengkap,

                'ruangan' =>
                    $pendaftaran->kasur?->ruangan
                        ?->nama_ruangan,

                'nomor_kasur' =>
                    $pendaftaran->kasur?->nomor_kasur,
            ],

            'pembuat_resume' => [
                'wallet_address_dpjp' =>
                    $walletAddressDpjp,
            ],

            'resume_medis' => [
                'indikasi_dirawat' =>
                    $resumeData['indikasi_dirawat'] ?? null,

                'diagnosa_masuk' =>
                    $resumeData['diagnosa_masuk'] ?? null,

                'ringkasan_riwayat_penyakit' =>
                    $resumeData['ringkasan_riwayat_penyakit']
                        ?? null,

                'pemeriksaan_fisik' =>
                    $resumeData['pemeriksaan_fisik'] ?? null,

                'lab_usg_ekg_ctg' =>
                    $resumeData['lab_usg_ekg_ctg'] ?? null,

                'alergi' =>
                    $resumeData['alergi'] ?? null,

                'diet' =>
                    $resumeData['diet'] ?? null,

                'instruksi_edukasi' =>
                    $resumeData['instruksi_edukasi'] ?? null,

                'terapi_selama_dirawat' =>
                    $resumeData['terapi_selama_dirawat']
                        ?? null,

                'cara_pulang' =>
                    $resumeData['cara_pulang'] ?? null,

                'diagnosis_akhir' =>
                    $diagnosis,

                'tindakan_medis' =>
                    $tindakan,
            ],
        ];
    }

    /**
     * Menyimpan hasil transaksi validasi Karu/KRM
     * ke database MySQL.
     *
     * Kepala Ruangan:
     * - mengubah status menjadi pending_krm.
     *
     * Kepala Rekam Medis:
     * - mengubah status menjadi finalized.
     */
    public function storeBlockchainData(
        VerifikasiRekamMedisDTO $dto
    ): RekamMedisBlockchain {
        $rmb = RekamMedisBlockchain::firstOrNew([
            'id_pendaftaran' => $dto->id_pendaftaran,
        ]);

        if ($dto->tahap === 'karu') {
            if (!empty($rmb->tx_hash_karu)) {
                throw new RuntimeException(
                    'Validasi Kepala Ruangan sudah pernah dilakukan.'
                );
            }

            if (
                !empty($rmb->tx_hash_krm)
                || $rmb->status_blockchain === 'finalized'
            ) {
                throw new RuntimeException(
                    'Dokumen sudah difinalisasi oleh Kepala Rekam Medis.'
                );
            }

            $rmb->status_blockchain = 'pending_krm';
            $rmb->wallet_karu = $dto->wallet;
            $rmb->tx_hash_karu = $dto->tx_hash;
            $rmb->verified_at_karu = Carbon::now();
        }

        if ($dto->tahap === 'krm') {
            if (empty($rmb->tx_hash_karu)) {
                throw new RuntimeException(
                    'Dokumen belum divalidasi oleh Kepala Ruangan.'
                );
            }

            if (
                !empty($rmb->tx_hash_krm)
                || $rmb->status_blockchain === 'finalized'
            ) {
                throw new RuntimeException(
                    'Finalisasi Kepala Rekam Medis sudah pernah dilakukan.'
                );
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