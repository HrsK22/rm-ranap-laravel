<?php

namespace App\Http\Controllers\Perawat;

use App\DTOs\Cppt\CpptDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\StoreCpptRequest;
use App\Http\Requests\Cppt\StoreKoreksiCpptRequest;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Services\Cppt\CpptService;
use App\Services\Cppt\KoreksiCpptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CpptController extends Controller
{
    public function __construct(
        private readonly CpptService $cpptService,
        private readonly KoreksiCpptService $koreksiCpptService
    ) {}

    public function index(
        Request $request
    ): View {
        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pendaftarans = $this->cpptService
            ->getActivePatients(
                10,
                $search !== ''
                    ? $search
                    : null
            );

        return view(
            'perawat.cppt.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    public function show(
        Pendaftaran $pendaftaran
    ): View {
        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'resumeMedis',
            'rekamMedisBlockchain',
        ]);

        $cppts = $this->cpptService
            ->getHistoryByPendaftaran(
                $pendaftaran->id_pendaftaran
            );

        return view(
            'perawat.cppt.show',
            compact(
                'pendaftaran',
                'cppts'
            )
        );
    }

    public function create(
        Pendaftaran $pendaftaran
    ): View|RedirectResponse {
        try {
            $data = $this->cpptService
                ->getCreateData(
                    $pendaftaran
                );

            return view(
                'perawat.cppt.create',
                $data
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'perawat.cppt.show',
                    $pendaftaran->id_pendaftaran
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menyimpan CPPT baru langsung ke MySQL.
     */
    public function store(
        StoreCpptRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse|JsonResponse {
        try {
            $dto = CpptDTO::fromRequest(
                $request
            );

            $cppt = $this->cpptService
                ->create(
                    $dto
                );

            /*
             * Dukungan JSON sementara tetap dipertahankan
             * agar controller tetap aman selama Blade lama
             * belum selesai direvisi.
             */
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,

                    'message' =>
                        'Catatan CPPT berhasil disimpan.',

                    'data' => [
                        'id_cppt' =>
                            $cppt->id_cppt,

                        'no_registrasi' =>
                            $pendaftaran->no_registrasi,

                        'cppt_ke' =>
                            $cppt->cppt_ke,

                        'versi' =>
                            $cppt->versi,

                        'is_active' =>
                            $cppt->is_active,
                    ],
                ]);
            }

            return redirect()
                ->route(
                    'perawat.cppt.show',
                    $pendaftaran->id_pendaftaran
                )
                ->with(
                    'success',
                    'Catatan CPPT berhasil ditambahkan.'
                );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menampilkan form koreksi CPPT.
     */
    public function koreksi(
        Cppt $cppt
    ): View|RedirectResponse {
        try {
            $cppt->load([
                'pendaftaran.pasien',
                'pendaftaran.dpjp',
                'pendaftaran.kasur.ruangan',
                'pembuat',
                'verifikator',
                'koreksi',
            ]);

            $this->koreksiCpptService
                ->pastikanCpptSiapDikoreksi(
                    $cppt
                );

            return view(
                'perawat.cppt.koreksi',
                [
                    'cppt' =>
                        $cppt,

                    'pendaftaran' =>
                        $cppt->pendaftaran,
                ]
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'perawat.cppt.show',
                    $cppt->id_pendaftaran
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menyimpan versi koreksi CPPT langsung ke MySQL.
     */
    public function storeKoreksi(
        StoreKoreksiCpptRequest $request,
        Cppt $cppt
    ): RedirectResponse|JsonResponse {
        try {
            $cppt->load([
                'pendaftaran',
                'koreksi',
            ]);

            $dto = CpptDTO::fromKoreksiRequest(
                $request,
                $cppt
            );

            $cpptKoreksi =
                $this->koreksiCpptService
                    ->koreksi(
                        cpptAsal: $cppt,
                        dto: $dto
                    );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,

                    'message' =>
                        'Koreksi CPPT berhasil disimpan.',

                    'data' => [
                        'id_cppt' =>
                            $cpptKoreksi->id_cppt,

                        'id_cppt_asal' =>
                            $cppt->id_cppt,

                        'no_registrasi' =>
                            $cppt->pendaftaran
                                ->no_registrasi,

                        'cppt_ke' =>
                            $cpptKoreksi->cppt_ke,

                        'versi' =>
                            $cpptKoreksi->versi,

                        'is_active' =>
                            $cpptKoreksi->is_active,
                    ],
                ]);
            }

            return redirect()
                ->route(
                    'perawat.cppt.show',
                    $cppt->id_pendaftaran
                )
                ->with(
                    'success',
                    'Koreksi CPPT berhasil disimpan.'
                );
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }
}