<?php

namespace App\Services\Arsip;

use App\Models\Pasien;
use App\Models\Pendaftaran;
use Illuminate\Pagination\LengthAwarePaginator;

class ArsipRekamMedisService
{
    /**
     * Mengambil daftar pasien yang memiliki setidaknya satu dokumen rekam medis
     * dengan status FINALIZED.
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

        return $query->paginate($perPage)->withQueryString();;
    }

    /**
     * Mengambil riwayat rawat inap milik satu pasien
     * yang status blockchain-nya sudah FINALIZED.
     */
    public function getRiwayatFinalByPasien(
        int $idPasien,
        ?int $tahun = null
    ) {
        $query = Pendaftaran::with([
                'kasur.ruangan',
                'dpjp',
                'rekamMedisBlockchain',
                'resumeMedis',
            ])
            ->where('id_pasien', $idPasien)
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->where('status_blockchain', 'finalized');
            });

        if ($tahun !== null) {
            $query->whereYear('tanggal_masuk', $tahun);
        }

        return $query
            ->orderBy('tanggal_keluar', 'desc')
            ->get();
    }

    public function getTahunRiwayatFinalByPasien(int $idPasien)
    {
        return Pendaftaran::query()
            ->where('id_pasien', $idPasien)
            ->whereNotNull('tanggal_masuk')
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->where('status_blockchain', 'finalized');
            })
            ->selectRaw('YEAR(tanggal_masuk) as tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun)
            ->values();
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

                // Semua riwayat CPPT, termasuk CPPT asli dan CPPT koreksi.
                'cppts' => function ($query) {
                    $query->orderBy('waktu_catatan', 'asc')
                        ->orderBy('id_cppt', 'asc');
                },
                'cppts.pembuat',
                'cppts.verifikator',
                'cppts.cpptAsal',
                'cppts.koreksi',

                // CPPT aktif, yaitu CPPT yang belum digantikan oleh dokumen koreksi.
                'cpptsAktif' => function ($query) {
                    $query->orderBy('waktu_catatan', 'asc')
                        ->orderBy('id_cppt', 'asc');
                },
                'cpptsAktif.pembuat',
                'cpptsAktif.verifikator',

                // Resume Medis aktif.
                'resumeMedis.diagnosis',
                'resumeMedis.tindakan',
                'resumeMedis.resumeAsal',
                'resumeMedis.koreksi',

                // Seluruh riwayat Resume Medis, termasuk resume awal dan koreksi.
                'resumeMedisRiwayat.diagnosis',
                'resumeMedisRiwayat.tindakan',
                'resumeMedisRiwayat.resumeAsal',
                'resumeMedisRiwayat.koreksi',
            ])
            ->whereHas('rekamMedisBlockchain', function ($q) {
                $q->where('status_blockchain', 'finalized');
            })
            ->findOrFail($idPendaftaran);
    }
}