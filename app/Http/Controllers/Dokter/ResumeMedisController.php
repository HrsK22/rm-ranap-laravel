<?php

namespace App\Http\Controllers\Dokter;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResumeMedis\PrepareResumeIpfsRequest;
use App\Http\Requests\ResumeMedis\StoreResumeMedisRequest;
use App\Models\Pendaftaran;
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

    /**
     * Tahap 1:
     * Upload payload Resume Medis ke IPFS.
     *
     * Catatan:
     * - Belum menyimpan data ke tabel resume_mediss.
     * - Jika MetaMask dibatalkan setelah tahap ini, database tetap bersih.
     */
    public function prepareIpfs(
        PrepareResumeIpfsRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $request->merge([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'verified_by_dpjp' => (int) $user->getKey(),
            ]);

            $dto = ResumeMedisDTO::fromRequest($request);

            $data = $this->resumeMedisService->prepareIpfs($dto);

            return response()->json([
                'success' => true,
                'message' => 'Payload Resume Medis berhasil diupload ke IPFS.',
                'data' => [
                    'no_registrasi' => $data['no_registrasi'],
                    'cid_ipfs' => $data['cid_ipfs'],
                    'wallet_address_dpjp' => $request->validated('wallet_address_dpjp'),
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
     * Simpan Resume Medis ke database setelah transaksi submitResume()
     * berhasil dikonfirmasi oleh MetaMask.
     */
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

            $resume = $this->resumeMedisService->createAfterBlockchain($dto);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Resume Medis berhasil disimpan setelah transaksi blockchain berhasil.',
                    'data' => [
                        'id_resume' => $resume->id_resume,
                        'no_registrasi' => $pendaftaran->no_registrasi,
                        'cid_ipfs' => $resume->cid_ipfs,
                        'tx_hash' => $resume->tx_hash,
                        'wallet_address_dpjp' => $resume->wallet_address_dpjp,
                    ],
                ]);
            }

            return redirect()
                ->route('dokter.resume-medis.index')
                ->with('success', 'Resume Medis berhasil disimpan dan pasien telah dipulangkan.');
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