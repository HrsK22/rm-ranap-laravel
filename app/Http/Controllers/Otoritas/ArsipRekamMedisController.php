<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Services\Arsip\ArsipRekamMedisService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ArsipRekamMedisController extends Controller
{
    public function __construct(
        private readonly ArsipRekamMedisService $arsipService
    ) {}

    /**
     * Menampilkan daftar pasien yang memiliki
     * rekam medis FINALIZED.
     */
    public function index(
        Request $request
    ): View {
        $user = $request->user();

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
                'Akses ditolak. Hanya Kepala Rekam Medis yang dapat mengakses arsip.'
            );
        }

        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pasiens =
            $this->arsipService
                ->getPaginatedPasienWithArsip(
                    perPage:
                        10,

                    search:
                        $search !== ''
                            ? $search
                            : null
                );

        return view(
            'otoritas.arsip.index',
            compact(
                'pasiens',
                'search'
            )
        );
    }

    /**
     * Menampilkan riwayat rawat inap FINALIZED
     * milik satu pasien.
     */
    public function riwayat(
        Request $request,
        Pasien $pasien
    ): View {
        $user = $request->user();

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
                'Akses ditolak.'
            );
        }

        $tahunQuery =
            $request->query(
                'tahun'
            );

        $tahun =
            is_string($tahunQuery)
            && preg_match(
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
            'otoritas.arsip.riwayat',
            compact(
                'pasien',
                'riwayats',
                'tahun',
                'tahunTersedia'
            )
        );
    }

    /**
     * Menampilkan detail arsip rekam medis yang
     * sudah FINALIZED.
     *
     * Data klinis ditampilkan dari MySQL,
     * sedangkan bukti pencatatan dan verifikasi
     * blockchain ditampilkan melalui transaction hash
     * dan riwayat verifikasi yang tersimpan.
     */
    public function show(
        Request $request,
        int $idPendaftaran
    ): View {
        $user = $request->user();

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
                'Akses ditolak.'
            );
        }

        $pendaftaran =
            $this->arsipService
                ->getDetailPendaftaranFinal(
                    $idPendaftaran
                );

        return view(
            'otoritas.arsip.show',
            compact(
                'pendaftaran'
            )
        );
    }
}