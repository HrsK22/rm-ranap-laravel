<?php

namespace App\Services\Arsip;

use App\Models\Pasien;
use App\Models\Pendaftaran;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ArsipRekamMedisService
{
    /**
     * Mengambil daftar pasien yang memiliki setidaknya
     * satu Rekam Medis yang telah FINALIZED.
     */
    public function getPaginatedPasienWithArsip(
        int $perPage = 10,
        ?string $search = null
    ): LengthAwarePaginator {
        $query = Pasien::query()
            ->whereHas(
                'pendaftarans.rekamMedisBlockchain',
                function ($query) {
                    $query->where(
                        'status_finalisasi',
                        'finalized'
                    );
                }
            )
            ->orderBy(
                'nama_lengkap',
                'asc'
            );

        if ($search !== null && $search !== '') {
            $query->where(
                function ($query) use ($search) {
                    $query
                        ->where(
                            'nama_lengkap',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'no_rm',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'nik',
                            'like',
                            "%{$search}%"
                        );
                }
            );
        }

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil seluruh riwayat rawat inap FINALIZED
     * milik satu pasien.
     */
    public function getRiwayatFinalByPasien(
        int $idPasien,
        ?int $tahun = null
    ): Collection {
        $query = Pendaftaran::query()
            ->with([
                'kasur.ruangan',
                'dpjp',
                'rekamMedisBlockchain.verifikatorDpjp',
                'rekamMedisBlockchain.finalizerKaru',
                'resumeMedis',
            ])
            ->where(
                'id_pasien',
                $idPasien
            )
            ->whereHas(
                'rekamMedisBlockchain',
                function ($query) {
                    $query->where(
                        'status_finalisasi',
                        'finalized'
                    );
                }
            );

        if ($tahun !== null) {
            $query->whereYear(
                'tanggal_masuk',
                $tahun
            );
        }

        return $query
            ->orderByDesc(
                'tanggal_keluar'
            )
            ->orderByDesc(
                'id_pendaftaran'
            )
            ->get();
    }

    /**
     * Mengambil daftar tahun rawat inap FINALIZED
     * milik satu pasien.
     */
    public function getTahunRiwayatFinalByPasien(
        int $idPasien
    ): Collection {
        return Pendaftaran::query()
            ->where(
                'id_pasien',
                $idPasien
            )
            ->whereNotNull(
                'tanggal_masuk'
            )
            ->whereHas(
                'rekamMedisBlockchain',
                function ($query) {
                    $query->where(
                        'status_finalisasi',
                        'finalized'
                    );
                }
            )
            ->selectRaw(
                'YEAR(tanggal_masuk) as tahun'
            )
            ->distinct()
            ->orderByDesc(
                'tahun'
            )
            ->pluck(
                'tahun'
            )
            ->map(
                fn ($tahun) => (int) $tahun
            )
            ->values();
    }

    /**
     * Mengambil satu Rekam Medis FINALIZED.
     *
     * Data yang dimuat di sini digunakan untuk:
     * - informasi dasar pasien/pendaftaran;
     * - referensi transaksi blockchain;
     * - membangun snapshot MySQL sebagai pembanding
     *   terhadap snapshot final blockchain.
     *
     * Data klinis yang nantinya ditampilkan pada halaman
     * Detail Arsip tidak langsung diambil dari model ini,
     * melainkan dari hasil pembacaan blockchain setelah
     * validasi integritas berhasil.
     */
    public function getDetailPendaftaranFinal(
        int $idPendaftaran
    ): Pendaftaran {
        return Pendaftaran::query()
            ->with([
                'pasien',
                'dpjp',
                'kasur.ruangan',

                'rekamMedisBlockchain.verifikatorDpjp',
                'rekamMedisBlockchain.finalizerKaru',

                'cpptsAktif' => function ($query) {
                    $query
                        ->orderBy(
                            'cppt_ke'
                        )
                        ->orderBy(
                            'versi'
                        );
                },
                'cpptsAktif.pembuat',
                'cpptsAktif.verifikator',

                'resumeMedis.diagnosis',
                'resumeMedis.tindakan',
            ])
            ->whereHas(
                'rekamMedisBlockchain',
                function ($query) {
                    $query->where(
                        'status_finalisasi',
                        'finalized'
                    );
                }
            )
            ->findOrFail(
                $idPendaftaran
            );
    }
}