<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Http\Requests\ResumeMedis\StoreResumeBlockchainRequest;
use App\Http\Requests\ResumeMedis\StoreResumeMedisRequest;
use App\Models\Pendaftaran;
use App\Models\ResumeMedis;
use App\Services\ResumeMedis\ResumeMedisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResumeMedisController extends Controller
{
    public function __construct(
        private readonly ResumeMedisService $resumeMedisService
    ) {}

    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $search = $request->query('search');
        $idDpjp = (int) $user->getKey();

        $pendaftarans = $this->resumeMedisService->getPatientsForResume(
            idDpjp: $idDpjp,
            perPage: 10,
            search: $search
        );

        return view('dokter.resume_medis.index', compact('pendaftarans', 'search'));
    }

    public function create(Request $request, Pendaftaran $pendaftaran): View|RedirectResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $data = $this->resumeMedisService->getCreateData(
                pendaftaran: $pendaftaran,
                idDpjp: (int) $user->getKey()
            );

            return view('dokter.resume_medis.create', $data);
        } catch (\Throwable $e) {
            return redirect()
                ->route('dokter.resume-medis.index')
                ->with('error', $e->getMessage());
        }
    }

    public function store(StoreResumeMedisRequest $request, Pendaftaran $pendaftaran): RedirectResponse|JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $request->merge([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'verified_by_dpjp' => (int) $user->getKey(),
            ]);

            $dto = ResumeMedisDTO::fromRequest($request);

            $resume = $this->resumeMedisService->createWithIpfs($dto);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Resume Medis berhasil disimpan dan diupload ke IPFS.',
                    'data' => [
                        'id_resume' => $resume->id_resume,
                        'no_registrasi' => $pendaftaran->no_registrasi,
                        'cid_ipfs' => $resume->cid_ipfs,
                        'wallet_address_dpjp' => $resume->wallet_address_dpjp,
                    ],
                ]);
            }

            return redirect()
                ->route('dokter.resume-medis.index')
                ->with('success', 'Resume Medis berhasil disimpan dan diupload ke IPFS.');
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
        StoreResumeBlockchainRequest $request,
        Pendaftaran $pendaftaran,
        ResumeMedis $resumeMedis
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $this->resumeMedisService->storeBlockchainData(
                pendaftaran: $pendaftaran,
                resume: $resumeMedis,
                idDpjp: (int) $user->getKey(),
                walletAddressDpjp: $request->validated('wallet_address_dpjp'),
                txHash: $request->validated('tx_hash')
            );

            return response()->json([
                'success' => true,
                'message' => 'Data transaksi blockchain Resume Medis berhasil disimpan.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}