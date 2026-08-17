<?php

namespace App\Http\Controllers\KepalaRekamMedis;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Services\Arsip\ArsipRekamMedisService;
use App\Services\Arsip\IntegritasArsipRekamMedisService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ArsipRekamMedisController extends Controller
{
    public function __construct(
        private readonly ArsipRekamMedisService $arsipService,
        private readonly IntegritasArsipRekamMedisService $integritasService
    ) {}

    /**
     * Menampilkan daftar pasien yang memiliki
     * Arsip Rekam Medis FINALIZED.
     */
    public function index(
        Request $request
    ): View {
        $this->ensureKepalaRekamMedis(
            $request
        );

        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pasiens =
            $this->arsipService
                ->getPaginatedPasienWithArsip(
                    perPage: 10,

                    search:
                        $search !== ''
                            ? $search
                            : null
                );

        return view(
            'kepala_rekam_medis.arsip.index',
            compact(
                'pasiens',
                'search'
            )
        );
    }

    /**
     * Menampilkan seluruh riwayat rawat inap
     * FINALIZED milik satu pasien.
     */
    public function riwayat(
        Request $request,
        Pasien $pasien
    ): View {
        $this->ensureKepalaRekamMedis(
            $request
        );

        $tahunQuery =
            $request->query(
                'tahun'
            );

        $tahun =
            is_string($tahunQuery)
            &&
            preg_match(
                '/^\d{4}$/',
                $tahunQuery
            )
                ? (int) $tahunQuery
                : null;

        $tahunTersedia =
            $this->arsipService
                ->getTahunRiwayatFinalByPasien(
                    $pasien->id_pasien
                );

        $riwayats =
            $this->arsipService
                ->getRiwayatFinalByPasien(
                    idPasien:
                        $pasien->id_pasien,

                    tahun:
                        $tahun
                );

        return view(
            'kepala_rekam_medis.arsip.riwayat',
            compact(
                'pasien',
                'riwayats',
                'tahun',
                'tahunTersedia'
            )
        );
    }

    /**
     * Menampilkan Detail Arsip Rekam Medis.
     *
     * Sebelum data klinis ditampilkan, sistem:
     *
     * 1. mengambil snapshot final MySQL;
     * 2. membaca snapshot final dari Smart Contract;
     * 3. membandingkan keduanya;
     * 4. hanya membuka data klinis apabila integritas valid.
     *
     * Jika valid, data klinis yang diberikan ke view
     * berasal dari blockchain.
     */
    public function show(
        Request $request,
        int $idPendaftaran
    ): View {
        $this->ensureKepalaRekamMedis(
            $request
        );

        $pendaftaran =
            $this->arsipService
                ->getDetailPendaftaranFinal(
                    $idPendaftaran
                );

        $integritas =
            $this->integritasService
                ->validate(
                    $pendaftaran
                );

        /*
         * Pada kondisi valid:
         * berisi snapshot klinis blockchain.
         *
         * Pada mismatch/unavailable:
         * bernilai null sehingga data klinis
         * tidak dapat dibuka oleh view.
         */
        $arsipData =
            $integritas['data']
            ?? null;

        $rekamMedisBlockchain =
            $pendaftaran
                ->rekamMedisBlockchain;

        return view(
            'kepala_rekam_medis.arsip.show',
            compact(
                'pendaftaran',
                'rekamMedisBlockchain',
                'integritas',
                'arsipData'
            )
        );
    }

    /**
     * Memastikan hanya Kepala Rekam Medis
     * yang dapat mengakses modul arsip.
     */
    private function ensureKepalaRekamMedis(
        Request $request
    ): void {
        $user =
            $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        if (
            $user->getRawRole()
            !== 'Kepala Rekam Medis'
        ) {
            abort(
                403,
                'Akses ditolak. Hanya Kepala Rekam Medis yang dapat mengakses Arsip Rekam Medis.'
            );
        }
    }
}