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
                $q->where('status_blockchain', 'finalized');
            })
            ->orderBy('nama_lengkap', 'asc');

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
     * Mengambil riwayat rawat inap milik satu pasien
     * yang status blockchain-nya sudah FINALIZED.
     */
    public function getRiwayatFinalByPasien(int $idPasien)
    {
        return Pendaftaran::with([
                'kasur.ruangan',
                'dpjp',
                'rekamMedisBlockchain',
            ])
            ->where('id_pasien', $idPasien)
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->where('status_blockchain', 'finalized');
            })
            ->orderBy('tanggal_keluar', 'desc')
            ->get();
    }

    /**
     * Mengambil detail spesifik dari satu pendaftaran FINALIZED
     * untuk halaman arsip rekam medis.
     */
    public function getDetailPendaftaranFinal(int $idPendaftaran): Pendaftaran
    {
        return Pendaftaran::with([
                'pasien',
                'dpjp',
                'kasur.ruangan',
                'rekamMedisBlockchain',

                // CPPT lengkap beserta CID, tx hash submit, dan verifikator DPJP
                'cppts' => function ($query) {
                    $query->orderBy('waktu_catatan', 'asc');
                },
                'cppts.pembuat',
                'cppts.verifikator',

                // Resume Medis lengkap beserta CID, tx hash, diagnosis, dan tindakan
                'resumeMedis.diagnosis',
                'resumeMedis.tindakan',
            ])
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->where('status_blockchain', 'finalized');
            })
            ->findOrFail($idPendaftaran);
    }
}