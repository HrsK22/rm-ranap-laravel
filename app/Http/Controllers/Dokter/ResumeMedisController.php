<?php

namespace App\Http\Controllers\Dokter;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResumeMedis\PrepareKoreksiResumeBlockchainRequest;
use App\Http\Requests\ResumeMedis\PrepareResumeBlockchainRequest;
use App\Http\Requests\ResumeMedis\StoreKoreksiResumeBlockchainRequest;
use App\Http\Requests\ResumeMedis\StoreResumeMedisRequest;
use App\Models\Diagnosis;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Models\Tindakan;
use App\Services\ResumeMedis\KoreksiResumeMedisService;
use App\Services\ResumeMedis\ResumeMedisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ResumeMedisController extends Controller
{
    public function __construct(
        private readonly ResumeMedisService $resumeMedisService,
        private readonly KoreksiResumeMedisService $koreksiResumeMedisService
    ) {}

    public function index(
        Request $request
    ): View {
        /** @var \App\Models\User|null $user */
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
            $this->resumeMedisService
                ->getPatientsForResume(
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
            'dokter.resume_medis.index',
            compact(
                'pendaftarans',
                'search'
            )
        );
    }

    public function create(
        Request $request,
        Pendaftaran $pendaftaran
    ): View|RedirectResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $data =
                $this->resumeMedisService
                    ->getCreateData(
                        pendaftaran:
                            $pendaftaran,

                        idDpjp:
                            (int) $user->getKey()
                    );

            return view(
                'dokter.resume_medis.create',
                $data
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Tahap 1 Resume Medis:
     *
     * Menyiapkan full snapshot Resume Medis
     * yang akan dikirim langsung ke smart contract
     * melalui submitResume().
     *
     * Belum menyimpan Resume Medis ke MySQL.
     */
    public function prepareBlockchain(
        PrepareResumeBlockchainRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            $dto =
                ResumeMedisDTO::fromRequest(
                    $request
                );

            $walletAddressDpjp =
                (string) $request->validated(
                    'wallet_address_dpjp'
                );

            $data =
                $this->resumeMedisService
                    ->prepareBlockchain(
                        dto:
                            $dto,

                        walletAddressDpjp:
                            $walletAddressDpjp
                    );

            return response()->json([
                'success' => true,

                'message' =>
                    'Data Resume Medis siap dikirim ke blockchain.',

                'data' => array_merge(
                    $data,
                    [
                        'wallet_address_dpjp' =>
                            $walletAddressDpjp,
                    ]
                ),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tahap 2 Resume Medis:
     *
     * Menyimpan Resume Medis ke MySQL setelah
     * transaksi submitResume() berhasil melalui MetaMask.
     */
    public function store(
        StoreResumeMedisRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse|JsonResponse {
        try {
            $dto =
                ResumeMedisDTO::fromRequest(
                    $request
                );

            $walletAddressDpjp =
                (string) $request->validated(
                    'wallet_address_dpjp'
                );

            $txHash =
                (string) $request->validated(
                    'tx_hash'
                );

            $resume =
                $this->resumeMedisService
                    ->createAfterBlockchain(
                        dto:
                            $dto,

                        walletAddressDpjp:
                            $walletAddressDpjp,

                        txHash:
                            $txHash
                    );

            if ($request->expectsJson()) {
                $pendaftaranTerbaru =
                    $pendaftaran->fresh();

                return response()->json([
                    'success' => true,

                    'message' =>
                        'Resume Medis berhasil disimpan setelah transaksi blockchain berhasil.',

                    'data' => [
                        'id_resume' =>
                            $resume->id_resume,

                        'no_registrasi' =>
                            $pendaftaran->no_registrasi,

                        'versi' =>
                            $resume->versi,

                        'is_active' =>
                            $resume->is_active,

                        'tx_hash' =>
                            $resume->tx_hash,

                        'wallet_address_dpjp' =>
                            $resume
                                ->wallet_address_dpjp,

                        'tanggal_keluar' =>
                            $pendaftaranTerbaru
                                ?->tanggal_keluar
                                ?->toIso8601String(),

                        'status_perawatan' =>
                            $pendaftaranTerbaru
                                ?->status_perawatan,
                    ],
                ]);
            }

            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'success',
                    'Resume Medis berhasil disimpan dan proses rawat inap telah selesai.'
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
     * Menampilkan form koreksi Resume Medis.
     */
    public function koreksi(
        Request $request,
        ResumeMedis $resume
    ): View|RedirectResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $resume->load([
                'pendaftaran.pasien',
                'pendaftaran.dpjp',
                'pendaftaran.kasur.ruangan',
                'diagnosis',
                'tindakan',
                'resumeAsal',
                'koreksi',
            ]);

            if (!$resume->pendaftaran) {
                throw new RuntimeException(
                    'Data pendaftaran Resume Medis tidak ditemukan.'
                );
            }

            if (
                (int) $resume
                    ->pendaftaran
                    ->id_dpjp
                !== (int) $user->getKey()
            ) {
                throw new RuntimeException(
                    'Akses ditolak. Anda bukan DPJP untuk pasien ini.'
                );
            }

            $this->koreksiResumeMedisService
                ->pastikanResumeSiapDikoreksi(
                    $resume
                );

            return view(
                'dokter.resume_medis.koreksi',
                [
                    'resume' =>
                        $resume,

                    'pendaftaran' =>
                        $resume->pendaftaran,

                    'diagnoses' =>
                        Diagnosis::orderBy(
                            'kode'
                        )->get(),

                    'tindakans' =>
                        Tindakan::orderBy(
                            'kode'
                        )->get(),
                ]
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    /**
     * Tahap 1 koreksi Resume Medis:
     *
     * Menyiapkan full snapshot Resume versi baru
     * untuk transaksi koreksiResume().
     *
     * Belum menyimpan Resume koreksi ke MySQL.
     */
    public function prepareKoreksiBlockchain(
        PrepareKoreksiResumeBlockchainRequest $request,
        ResumeMedis $resume
    ): JsonResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $dto =
                ResumeMedisDTO::fromKoreksiRequest(
                    $request,
                    $resume
                );

            $walletAddressDpjp =
                (string) $request->validated(
                    'wallet_address_dpjp'
                );

            $data =
                $this->koreksiResumeMedisService
                    ->prepareBlockchain(
                        resumeAsal:
                            $resume,

                        dto:
                            $dto,

                        user:
                            $user,

                        walletAddressDpjp:
                            $walletAddressDpjp
                    );

            return response()->json([
                'success' => true,

                'message' =>
                    'Data koreksi Resume Medis siap dikirim ke blockchain.',

                'data' => array_merge(
                    [
                        'id_resume_asal' =>
                            $resume->id_resume,
                    ],
                    $data,
                    [
                        'wallet_address_dpjp' =>
                            $walletAddressDpjp,
                    ]
                ),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tahap 2 koreksi Resume Medis:
     *
     * Menyimpan Resume versi baru ke MySQL setelah
     * transaksi koreksiResume() berhasil melalui MetaMask.
     */
    public function storeKoreksi(
        StoreKoreksiResumeBlockchainRequest $request,
        ResumeMedis $resume
    ): RedirectResponse|JsonResponse {
        try {
            $dto =
                ResumeMedisDTO::fromKoreksiRequest(
                    $request,
                    $resume
                );

            $walletAddressDpjp =
                (string) $request->validated(
                    'wallet_address_dpjp'
                );

            $txHash =
                (string) $request->validated(
                    'tx_hash'
                );

            $resumeKoreksi =
                $this->koreksiResumeMedisService
                    ->simpanSetelahBlockchain(
                        resumeAsal:
                            $resume,

                        dto:
                            $dto,

                        walletAddressDpjp:
                            $walletAddressDpjp,

                        txHash:
                            $txHash
                    );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,

                    'message' =>
                        'Koreksi Resume Medis berhasil disimpan setelah transaksi blockchain berhasil.',

                    'data' => [
                        'id_resume' =>
                            $resumeKoreksi
                                ->id_resume,

                        'id_resume_asal' =>
                            $resume->id_resume,

                        'id_pendaftaran' =>
                            $resumeKoreksi
                                ->id_pendaftaran,

                        'versi' =>
                            $resumeKoreksi
                                ->versi,

                        'is_active' =>
                            $resumeKoreksi
                                ->is_active,

                        'tx_hash' =>
                            $resumeKoreksi
                                ->tx_hash,

                        'wallet_address_dpjp' =>
                            $resumeKoreksi
                                ->wallet_address_dpjp,
                    ],
                ]);
            }

            return redirect()
                ->route(
                    'dokter.resume-medis.index'
                )
                ->with(
                    'success',
                    'Koreksi Resume Medis berhasil disimpan dan tercatat di blockchain.'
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