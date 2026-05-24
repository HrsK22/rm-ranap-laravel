<?php

namespace App\Services\Arsip;

use App\Models\Pasien;
use App\Models\Pendaftaran;
use Illuminate\Pagination\LengthAwarePaginator;

class ArsipRekamMedisService
{
    /**
     * Mengambil daftar pasien yang memiliki setidaknya 1 dokumen rekam medis FINALIZED.
     */
    public function getPaginatedPasienWithArsip(int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = Pasien::whereHas('pendaftarans.rekamMedisBlockchain', function ($q) {
            // Hanya ambil pasien yang punya dokumen dengan tx_hash_krm (Finalized)
            $q->whereNotNull('tx_hash_krm');
        })->orderBy('nama_lengkap', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('no_rm', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Mengambil riwayat rawat inap (pendaftaran) milik satu pasien tertentu
     * yang status blockchain-nya sudah FINALIZED.
     */
    public function getRiwayatFinalByPasien(int $idPasien)
    {
        return Pendaftaran::with(['kasur.ruangan', 'dpjp', 'rekamMedisBlockchain'])
            ->where('id_pasien', $idPasien)
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->whereNotNull('tx_hash_krm');
            })
            ->orderBy('tanggal_keluar', 'desc')
            ->get();
    }

    /**
     * Mengambil detail spesifik dari satu pendaftaran untuk dirender di halaman Show.
     * Sangat ringan karena kita TIDAK me-load relasi CPPT dan ResumeMedis di sini
     * (Data tersebut akan ditarik via IPFS di Frontend).
     */
    public function getDetailPendaftaranFinal(int $idPendaftaran): Pendaftaran
    {
        return Pendaftaran::with(['pasien', 'dpjp', 'kasur.ruangan', 'rekamMedisBlockchain'])
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->whereNotNull('tx_hash_krm');
            })
            ->findOrFail($idPendaftaran);
    }
}