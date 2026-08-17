<?php

namespace App\Http\Controllers\KepalaRuangan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verifikasi\LockFinalisasiRekamMedisRequest;
use App\Http\Requests\Verifikasi\RegisterFinalisasiTransactionRequest;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Services\Verifikasi\FinalisasiRekamMedisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class VerifikasiRekamMedisController extends Controller
{
    public function __construct(
        private readonly FinalisasiRekamMedisService $finalisasiService
    ) {}

    /**
     * Menampilkan antrean Rekam Medis yang sudah
     * diverifikasi DPJP dan menunggu finalisasi Karu.
     */
    public function index(
        Request $request
    ): View {
        $search = trim(
            (string) $request->query(
                'search',
                ''
            )
        );

        $pendaftarans =
            $this->finalisasiService
                ->getPaginatedList(
                    perPage: 10,
                    search: $search
                );

        return view(
            'kepala_ruangan.verifikasi_rekam_medis.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    /**
     * Menampilkan detail Rekam Medis sebelum
     * dilakukan finalisasi oleh Kepala Ruangan.
     */
    public function show(
        Pendaftaran $pendaftaran
    ): View|RedirectResponse {
        /** @var User $karu */
        $karu = Auth::user();

        try {
            $pendaftaran =
                $this->finalisasiService
                    ->getDetail(
                        $pendaftaran,
                        $karu
                    );

            return view(
                'kepala_ruangan.verifikasi_rekam_medis.show',
                compact(
                    'pendaftaran'
                )
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route(
                    'kepala-ruangan.verifikasi-rekam-medis.index'
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Menyiapkan snapshot dan lock finalisasi.
     *
     * Belum mengirim transaksi blockchain.
     */
    public function prepare(
        Pendaftaran $pendaftaran
    ): JsonResponse {
        /** @var User $karu */
        $karu = Auth::user();

        try {
            $prepared =
                $this->finalisasiService
                    ->prepareFinalization(
                        $pendaftaran,
                        $karu
                    );

            return response()->json([
                'success' =>
                    true,

                'message' =>
                    'Rekam Medis siap untuk difinalisasi.',

                'data' =>
                    $prepared,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' =>
                    false,

                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Mencatat transaction hash segera setelah
     * MetaMask berhasil melakukan broadcast.
     */
    public function submitted(
        RegisterFinalisasiTransactionRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        /** @var User $karu */
        $karu = Auth::user();

        $validated =
            $request->validated();

        try {
            $this->finalisasiService
                ->registerSubmittedTransaction(
                    pendaftaran:
                        $pendaftaran,

                    karu:
                        $karu,

                    lockToken:
                        $validated[
                            'lock_token'
                        ],

                    txHash:
                        $validated[
                            'tx_hash'
                        ]
                );

            return response()->json([
                'success' =>
                    true,

                'message' =>
                    'Transaction hash finalisasi berhasil dicatat.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' =>
                    false,

                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Memverifikasi transaksi submitted terhadap
     * blockchain dan menyelesaikan status finalized.
     */
    public function finalize(
        LockFinalisasiRekamMedisRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        /** @var User $karu */
        $karu = Auth::user();

        $validated =
            $request->validated();

        try {
            $result =
                $this->finalisasiService
                    ->finalizeSubmittedTransaction(
                        pendaftaran:
                            $pendaftaran,

                        karu:
                            $karu,

                        lockToken:
                            $validated[
                                'lock_token'
                            ]
                    );

            $request->session()->flash(
                'success',
                'Rekam Medis berhasil diverifikasi dan difinalisasi oleh Kepala Ruangan.'
            );

            return response()->json([
                'success' =>
                    true,

                'message' =>
                    'Rekam Medis berhasil difinalisasi.',

                'data' => [
                    'tx_hash' =>
                        $result[
                            'tx_hash'
                        ],

                    'wallet_karu' =>
                        $result[
                            'wallet_karu'
                        ],

                    'finalized_at' =>
                        $result[
                            'finalized_at'
                        ]?->toISOString(),
                ],
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' =>
                    false,

                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Membatalkan lock processing apabila MetaMask
     * ditolak/gagal sebelum transaction hash tersedia.
     */
    public function cancel(
        LockFinalisasiRekamMedisRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        /** @var User $karu */
        $karu = Auth::user();

        $validated =
            $request->validated();

        try {
            $this->finalisasiService
                ->cancelProcessing(
                    pendaftaran:
                        $pendaftaran,

                    karu:
                        $karu,

                    lockToken:
                        $validated[
                            'lock_token'
                        ]
                );

            return response()->json([
                'success' =>
                    true,

                'message' =>
                    'Proses finalisasi dibatalkan dan lock berhasil dilepas.',
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' =>
                    false,

                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Melepas state submitted setelah backend
     * membuktikan transaksi mengalami revert.
     */
    public function releaseFailed(
        LockFinalisasiRekamMedisRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        /** @var User $karu */
        $karu = Auth::user();

        $validated =
            $request->validated();

        try {
            $result =
                $this->finalisasiService
                    ->releaseFailedSubmission(
                        pendaftaran:
                            $pendaftaran,

                        karu:
                            $karu,

                        lockToken:
                            $validated[
                                'lock_token'
                            ]
                    );

            return response()->json([
                'success' =>
                    true,

                'message' =>
                    'Transaksi gagal telah diverifikasi dan proses finalisasi dapat dicoba kembali.',

                'data' => [
                    'failed_tx_hash' =>
                        $result[
                            'failed_tx_hash'
                        ],
                ],
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' =>
                    false,

                'message' =>
                    $e->getMessage(),
            ], 422);
        }
    }
}