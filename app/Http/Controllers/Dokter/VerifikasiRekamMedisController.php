<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verifikasi\VerifyRekamMedisDpjpRequest;
use App\Models\Pendaftaran;
use App\Services\Verifikasi\VerifikasiRekamMedisDpjpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class VerifikasiRekamMedisController extends Controller
{
    public function __construct(
        private readonly VerifikasiRekamMedisDpjpService $verifikasiService
    ) {}

    /**
     * Menampilkan daftar Rekam Medis pasien
     * yang menjadi tanggung jawab DPJP.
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

        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pendaftarans =
            $this->verifikasiService
                ->getPaginatedList(
                    idDpjp:
                        (int) $user->getKey(),

                    perPage:
                        10,

                    search:
                        $search !== ''
                            ? $search
                            : null
                );

        return view(
            'dokter.verifikasi_rekam_medis.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    /**
     * Menampilkan detail Rekam Medis
     * sebelum diverifikasi keseluruhan oleh DPJP.
     */
    public function show(
        Request $request,
        Pendaftaran $pendaftaran
    ): View {
        $user = $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        $pendaftaran =
            $this->verifikasiService
                ->getDetail(
                    pendaftaran:
                        $pendaftaran,

                    idDpjp:
                        (int) $user->getKey()
                );

        return view(
            'dokter.verifikasi_rekam_medis.show',
            compact(
                'pendaftaran'
            )
        );
    }

    /**
     * Melakukan verifikasi Rekam Medis keseluruhan
     * oleh DPJP.
     *
     * Proses hanya disimpan pada MySQL
     * dan tidak melakukan transaksi blockchain.
     */
    public function verify(
        VerifyRekamMedisDpjpRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse {
        $user = $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        try {
            $this->verifikasiService
                ->verify(
                    pendaftaran:
                        $pendaftaran,

                    idDpjp:
                        (int) $user->getKey()
                );

            return redirect()
                ->route(
                    'dokter.verifikasi-rekam-medis.show',
                    $pendaftaran
                )
                ->with(
                    'success',
                    'Rekam Medis berhasil diverifikasi oleh DPJP.'
                );
        } catch (RuntimeException $e) {
            return redirect()
                ->route(
                    'dokter.verifikasi-rekam-medis.show',
                    $pendaftaran
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }
}