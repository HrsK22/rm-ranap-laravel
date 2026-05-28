<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\VerifyCpptBlockchainRequest;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use App\Services\Cppt\CpptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CpptController extends Controller
{
    public function __construct(
        private readonly CpptService $cpptService
    ) {}

    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $search = $request->query('search');

        $pendaftarans = $this->cpptService->getPatientsForDpjp(
            idDpjp: (int) $user->getKey(),
            perPage: 10,
            search: $search
        );

        return view('dokter.cppt.index', compact('pendaftarans', 'search'));
    }

    public function show(Request $request, Pendaftaran $pendaftaran): View
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $data = $this->cpptService->getDpjpCpptDetail(
                pendaftaran: $pendaftaran,
                idDpjp: (int) $user->getKey()
            );

            return view('dokter.cppt.show', $data);
        } catch (\Throwable $e) {
            abort(403, $e->getMessage());
        }
    }

    public function verify(
        VerifyCpptBlockchainRequest $request,
        Pendaftaran $pendaftaran,
        Cppt $cppt
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $this->cpptService->verifyByDpjpBlockchain(
                pendaftaran: $pendaftaran,
                cppt: $cppt,
                idDpjp: (int) $user->getKey(),
                walletAddressDpjp: $request->validated('wallet_address_dpjp'),
                txHashVerifDpjp: $request->validated('tx_hash_verif_dpjp')
            );

            return response()->json([
                'success' => true,
                'message' => 'Catatan CPPT berhasil diverifikasi oleh DPJP.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}