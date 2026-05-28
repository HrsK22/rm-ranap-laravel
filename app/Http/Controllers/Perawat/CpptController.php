<?php

namespace App\Http\Controllers\Perawat;

use App\DTOs\Cppt\CpptDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\StoreCpptBlockchainRequest;
use App\Http\Requests\Cppt\StoreCpptRequest;
use App\Models\Cppt;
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

            $cppt = $this->cpptService->createWithIpfs($dto);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'CPPT berhasil disimpan dan diupload ke IPFS.',
                    'data' => [
                        'id_cppt' => $cppt->id_cppt,
                        'no_registrasi' => $pendaftaran->no_registrasi,
                        'cid_ipfs' => $cppt->cid_ipfs,
                        'wallet_address_perawat' => $cppt->wallet_address_perawat,
                    ],
                ]);
            }

            return redirect()
                ->route('perawat.cppt.show', $pendaftaran->id_pendaftaran)
                ->with('success', 'Catatan CPPT berhasil ditambahkan dan diupload ke IPFS.');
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

    public function storeBlockchain(
        StoreCpptBlockchainRequest $request,
        Pendaftaran $pendaftaran,
        Cppt $cppt
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $this->cpptService->storeSubmitBlockchainData(
                pendaftaran: $pendaftaran,
                cppt: $cppt,
                idPerawat: (int) $user->getKey(),
                walletAddressPerawat: $request->validated('wallet_address_perawat'),
                txHash: $request->validated('tx_hash'),
                blockchainCpptIndex: (int) $request->validated('blockchain_cppt_index')
            );

            return response()->json([
                'success' => true,
                'message' => 'Data transaksi blockchain CPPT berhasil disimpan.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}