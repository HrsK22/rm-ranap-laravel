<?php

namespace App\Http\Controllers\Perawat;

use App\DTOs\Cppt\CpptDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\PrepareCpptBlockchainRequest;
use App\Http\Requests\Cppt\PrepareKoreksiCpptBlockchainRequest;
use App\Http\Requests\Cppt\StoreCpptRequest;
use App\Http\Requests\Cppt\StoreKoreksiCpptBlockchainRequest;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Services\Cppt\CpptService;
use App\Services\Cppt\KoreksiCpptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CpptController extends Controller
{
    public function __construct(
        private readonly CpptService $cpptService,
        private readonly KoreksiCpptService $koreksiCpptService
    ) {}

    public function index(Request $request): View
    {
        $search = trim(
            (string) $request->query('search', '')
        );

        $pendaftarans = $this->cpptService
            ->getActivePatients(
                10,
                $search !== '' ? $search : null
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
     * Tahap 1 CPPT:
     * menyiapkan data yang akan dikirim langsung
     * ke smart contract melalui catatCPPT().
     *
     * Belum menyimpan CPPT ke MySQL.
     */
    public function prepareBlockchain(
        PrepareCpptBlockchainRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            $dto = CpptDTO::fromRequest(
                $request
            );

            $walletAddressPerawat =
                (string) $request->validated(
                    'wallet_address_perawat'
                );

            $data = $this->cpptService
                ->prepareBlockchain(
                    dto: $dto,
                    walletAddressPerawat:
                        $walletAddressPerawat
                );

            return response()->json([
                'success' => true,

                'message' =>
                    'Data CPPT siap dikirim ke blockchain.',

                'data' => array_merge(
                    $data,
                    [
                        'wallet_address_perawat' =>
                            $walletAddressPerawat,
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
     * Tahap 2 CPPT:
     * menyimpan CPPT ke MySQL setelah transaksi
     * catatCPPT() berhasil melalui MetaMask.
     */
    public function store(
        StoreCpptRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse|JsonResponse {
        try {
            $dto = CpptDTO::fromRequest(
                $request
            );

            $walletAddressPerawat =
                (string) $request->validated(
                    'wallet_address_perawat'
                );

            $txHash =
                (string) $request->validated(
                    'tx_hash'
                );

            $cppt = $this->cpptService
                ->createAfterBlockchain(
                    dto: $dto,
                    walletAddressPerawat:
                        $walletAddressPerawat,
                    txHash:
                        $txHash
                );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,

                    'message' =>
                        'CPPT berhasil disimpan setelah transaksi blockchain berhasil.',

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

                        'tx_hash' =>
                            $cppt->tx_hash,

                        'wallet_address_perawat' =>
                            $cppt->wallet_address_perawat,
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
                    'Catatan CPPT berhasil ditambahkan dan tercatat di blockchain.'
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
     * Tahap 1 koreksi CPPT:
     * menyiapkan full snapshot CPPT versi baru
     * untuk transaksi koreksiCPPT().
     *
     * Belum menyimpan versi koreksi ke MySQL.
     */
    public function prepareKoreksiBlockchain(
        PrepareKoreksiCpptBlockchainRequest $request,
        Cppt $cppt
    ): JsonResponse {
        try {
            $cppt->load([
                'pendaftaran',
                'pembuat',
                'koreksi',
            ]);

            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (!$user) {
                throw new RuntimeException(
                    'Pengguna tidak terautentikasi.'
                );
            }

            $dto = CpptDTO::fromKoreksiRequest(
                $request,
                $cppt
            );

            $walletAddressPerawat =
                (string) $request->validated(
                    'wallet_address_perawat'
                );

            $data = $this->koreksiCpptService
                ->prepareBlockchain(
                    cpptAsal:
                        $cppt,

                    dto:
                        $dto,

                    user:
                        $user,

                    walletAddressPerawat:
                        $walletAddressPerawat
                );

            return response()->json([
                'success' => true,

                'message' =>
                    'Data koreksi CPPT siap dikirim ke blockchain.',

                'data' => array_merge(
                    [
                        'id_cppt_asal' =>
                            $cppt->id_cppt,
                    ],
                    $data,
                    [
                        'wallet_address_perawat' =>
                            $walletAddressPerawat,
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
     * Tahap 2 koreksi CPPT:
     * menyimpan versi koreksi ke MySQL setelah
     * koreksiCPPT() berhasil melalui MetaMask.
     */
    public function storeKoreksi(
        StoreKoreksiCpptBlockchainRequest $request,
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

            $walletAddressPerawat =
                (string) $request->validated(
                    'wallet_address_perawat'
                );

            $txHash =
                (string) $request->validated(
                    'tx_hash'
                );

            $cpptKoreksi =
                $this->koreksiCpptService
                    ->simpanSetelahBlockchain(
                        cpptAsal:
                            $cppt,

                        dto:
                            $dto,

                        walletAddressPerawat:
                            $walletAddressPerawat,

                        txHash:
                            $txHash
                    );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,

                    'message' =>
                        'Koreksi CPPT berhasil disimpan setelah transaksi blockchain berhasil.',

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

                        'tx_hash' =>
                            $cpptKoreksi->tx_hash,

                        'wallet_address_perawat' =>
                            $cpptKoreksi
                                ->wallet_address_perawat,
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
                    'Koreksi CPPT berhasil dibuat dan tercatat di blockchain.'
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