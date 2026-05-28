<?php

namespace App\Http\Controllers\Perawat;

use App\DTOs\Cppt\CpptDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\PrepareCpptIpfsRequest;
use App\Http\Requests\Cppt\StoreCpptRequest;
use App\Models\Pendaftaran;
use App\Services\Cppt\CpptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CpptController extends Controller
{
    public function __construct(
        private readonly CpptService $cpptService
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('search');

        $pendaftarans = $this->cpptService->getActivePatients(10, $search);

        return view('perawat.cppt.index', compact('pendaftarans', 'search'));
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $pendaftaran->load(['pasien', 'dpjp', 'kasur.ruangan']);

        $cppts = $this->cpptService->getHistoryByPendaftaran($pendaftaran->id_pendaftaran);

        return view('perawat.cppt.show', compact('pendaftaran', 'cppts'));
    }

    public function create(Pendaftaran $pendaftaran): View|RedirectResponse
    {
        try {
            $data = $this->cpptService->getCreateData($pendaftaran);

            return view('perawat.cppt.create', $data);
        } catch (\Throwable $e) {
            return redirect()
                ->route('perawat.cppt.show', $pendaftaran->id_pendaftaran)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Tahap 1:
     * Generate payload CPPT dan upload ke IPFS.
     *
     * Catatan:
     * - Tidak menyimpan CPPT ke database.
     * - Jika MetaMask dibatalkan setelah tahap ini, database tetap bersih.
     */
    public function prepareIpfs(
        PrepareCpptIpfsRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $request->merge([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_user' => (int) $user->getKey(),
            ]);

            $dto = CpptDTO::fromRequest($request);

            $data = $this->cpptService->prepareIpfs($dto);

            return response()->json([
                'success' => true,
                'message' => 'Payload CPPT berhasil diupload ke IPFS.',
                'data' => [
                    'no_registrasi' => $data['no_registrasi'],
                    'cid_ipfs' => $data['cid_ipfs'],
                    'wallet_address_perawat' => $request->validated('wallet_address_perawat'),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tahap 2:
     * Simpan CPPT ke database setelah transaksi submitCPPT() berhasil di MetaMask.
     */
    public function store(StoreCpptRequest $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $request->merge([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_user' => (int) $user->getKey(),
            ]);

            $dto = CpptDTO::fromRequest($request);

            $cppt = $this->cpptService->createAfterBlockchain($dto);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'CPPT berhasil disimpan setelah transaksi blockchain berhasil.',
                    'data' => [
                        'id_cppt' => $cppt->id_cppt,
                        'no_registrasi' => $pendaftaran->no_registrasi,
                        'cid_ipfs' => $cppt->cid_ipfs,
                        'tx_hash' => $cppt->tx_hash,
                        'wallet_address_perawat' => $cppt->wallet_address_perawat,
                        'blockchain_cppt_index' => $cppt->blockchain_cppt_index,
                    ],
                ]);
            }

            return redirect()
                ->route('perawat.cppt.show', $pendaftaran->id_pendaftaran)
                ->with('success', 'Catatan CPPT berhasil ditambahkan dan tercatat di blockchain.');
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
                ->with('error', $e->getMessage());
        }
    }
}