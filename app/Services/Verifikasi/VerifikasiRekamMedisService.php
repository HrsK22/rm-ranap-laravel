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
                    ->orWhereHas(
                        'pasien',
                        function ($pq) use ($search) {
                            $pq->where(
                                'nama_lengkap',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
            });
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menyimpan hasil transaksi validasi Kepala Ruangan
     * atau Kepala Rekam Medis ke database MySQL.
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