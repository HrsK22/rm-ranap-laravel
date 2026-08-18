<?php

namespace App\Http\Controllers\KepalaRekamMedis;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Services\Arsip\ArsipRekamMedisService;
use App\Services\Arsip\IntegritasArsipRekamMedisService;
use Barryvdh\DomPDF\Facade\Pdf;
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
     * Mengunduh Arsip Rekam Medis dalam bentuk PDF.
     *
     * Validasi integritas dilakukan ulang pada saat
     * request download agar PDF tidak dibuat berdasarkan
     * status validasi dari halaman yang sebelumnya dibuka.
     *
     * Data klinis PDF hanya berasal dari blockchain.
     */
    public function download(
        Request $request,
        int $idPendaftaran
    ) {
        $this->ensureKepalaRekamMedis(
            $request
        );

        /*
        |--------------------------------------------------------------------------
        | 1. Ambil Arsip Rekam Medis finalized
        |--------------------------------------------------------------------------
        */

        $pendaftaran =
            $this->arsipService
                ->getDetailPendaftaranFinal(
                    $idPendaftaran
                );

        /*
        |--------------------------------------------------------------------------
        | 2. Validasi ulang MySQL terhadap blockchain
        |--------------------------------------------------------------------------
        */

        $integritas =
            $this->integritasService
                ->validate(
                    $pendaftaran
                );

        /*
        |--------------------------------------------------------------------------
        | 3. PDF hanya boleh dibuat apabila integritas valid
        |--------------------------------------------------------------------------
        */

        if (
            ($integritas['status'] ?? null)
            !== 'valid'
            ||
            !($integritas['is_valid'] ?? false)
            ||
            empty($integritas['data'])
        ) {
            $message =
                match (
                    $integritas['status']
                    ?? null
                ) {
                    'mismatch' =>
                        'PDF tidak dapat diunduh karena integritas Arsip Rekam Medis tidak sesuai dengan blockchain.',

                    'unavailable' =>
                        'PDF tidak dapat diunduh karena validasi blockchain belum dapat dilakukan. Silakan coba kembali.',

                    default =>
                        'PDF tidak dapat diunduh karena integritas Arsip Rekam Medis belum dapat diverifikasi.',
                };

            return redirect()
                ->route(
                    'kepala-rekam-medis.arsip.show',
                    $pendaftaran
                        ->id_pendaftaran
                )
                ->with(
                    'error',
                    $message
                );
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Data klinis untuk PDF berasal dari blockchain
        |--------------------------------------------------------------------------
        */

        $arsipData =
            $integritas['data'];

        $rekamMedisBlockchain =
            $pendaftaran
                ->rekamMedisBlockchain;

        /*
        |--------------------------------------------------------------------------
        | 5. Bentuk nama file yang aman
        |--------------------------------------------------------------------------
        */

        $noRegistrasi =
            preg_replace(
                '/[^A-Za-z0-9_-]+/',
                '-',
                (string) $pendaftaran
                    ->no_registrasi
            );

        $filename =
            'Rekam-Medis-'
            . $noRegistrasi
            . '.pdf';

        /*
        |--------------------------------------------------------------------------
        | 6. Render PDF
        |--------------------------------------------------------------------------
        */

        $pdf =
            Pdf::loadView(
                'kepala_rekam_medis.arsip.pdf',
                [
                    'pendaftaran' =>
                        $pendaftaran,

                    'rekamMedisBlockchain' =>
                        $rekamMedisBlockchain,

                    'arsipData' =>
                        $arsipData,

                    'dicetakPada' =>
                        now(),
                ]
            )
                ->setPaper(
                    'a4',
                    'portrait'
                );

        return $pdf->download(
            $filename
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