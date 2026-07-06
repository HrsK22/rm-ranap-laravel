<?php

namespace App\Http\Controllers\Dokter;

use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResumeMedis\PrepareKoreksiResumeIpfsRequest;
use App\Http\Requests\ResumeMedis\PrepareResumeIpfsRequest;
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

class ResumeMedisController extends Controller
{
    public function __construct(
        private readonly ResumeMedisService $resumeMedisService,
        private readonly KoreksiResumeMedisService $koreksiResumeMedisService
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
     * Upload payload Resume Medis awal ke IPFS.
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
     * Simpan Resume Medis awal ke database setelah transaksi submitResume()
     * berhasil dikonfirmasi oleh MetaMask.
     */
    public function store(
        StoreResumeMedisRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse|JsonResponse {
        try {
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

    /**
     * Menampilkan form koreksi Resume Medis.
     *
     * Resume lama tidak diubah.
     * Koreksi akan dibuat sebagai Resume Medis baru dengan resume_id_asal.
     */
    public function koreksi(Request $request, ResumeMedis $resume): View|RedirectResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $resume->load([
                'pendaftaran.pasien',
                'pendaftaran.dpjp',
                'pendaftaran.kasur.ruangan',
                'diagnosis',
                'tindakan',
                'resumeAsal',
                'koreksi',
            ]);

            if ((int) $resume->pendaftaran->id_dpjp !== (int) $user->getKey()) {
                throw new \RuntimeException('Akses ditolak. Anda bukan DPJP untuk pasien ini.');
            }

            $this->koreksiResumeMedisService->pastikanResumeSiapDikoreksi($resume);

            return view('dokter.resume_medis.koreksi', [
                'resume' => $resume,
                'pendaftaran' => $resume->pendaftaran,
                'diagnoses' => Diagnosis::orderBy('kode')->get(),
                'tindakans' => Tindakan::orderBy('kode')->get(),
            ]);
        } catch (\Throwable $e) {
            return redirect()
                ->route('dokter.resume-medis.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Tahap 1 koreksi:
     * Upload payload koreksi Resume Medis ke IPFS.
     *
     * Belum menyimpan Resume koreksi ke database.
     */
    public function prepareKoreksiIpfs(
        PrepareKoreksiResumeIpfsRequest $request,
        ResumeMedis $resume
    ): JsonResponse {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $dto = ResumeMedisDTO::fromKoreksiRequest($request, $resume);

            $data = $this->koreksiResumeMedisService->buatDokumenKoreksiIpfs(
                resumeAsal: $resume,
                dto: $dto,
                user: $user
            );

            $resume->loadMissing('pendaftaran');

            return response()->json([
                'success' => true,
                'message' => 'Payload koreksi Resume Medis berhasil diupload ke IPFS.',
                'data' => [
                    'id_resume_asal' => $resume->id_resume,
                    'no_registrasi' => $resume->pendaftaran?->no_registrasi,
                    'cid_ipfs_asal' => $resume->cid_ipfs,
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
     * Tahap 2 koreksi:
     * Simpan Resume Medis koreksi ke database setelah transaksi koreksiResume()
     * berhasil dikonfirmasi oleh MetaMask.
     */
    public function storeKoreksi(
        StoreKoreksiResumeBlockchainRequest $request,
        ResumeMedis $resume
    ): RedirectResponse|JsonResponse {
        try {
            $dto = ResumeMedisDTO::fromKoreksiRequest($request, $resume);

            $resumeKoreksi = $this->koreksiResumeMedisService->simpanSetelahBlockchain(
                resumeAsal: $resume,
                dto: $dto,
                cidIpfs: (string) $dto->cid_ipfs,
                txHash: (string) $dto->tx_hash
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Koreksi Resume Medis berhasil disimpan setelah transaksi blockchain berhasil.',
                    'data' => [
                        'id_resume' => $resumeKoreksi->id_resume,
                        'id_resume_asal' => $resume->id_resume,
                        'id_pendaftaran' => $resumeKoreksi->id_pendaftaran,
                        'cid_ipfs' => $resumeKoreksi->cid_ipfs,
                        'tx_hash' => $resumeKoreksi->tx_hash,
                        'wallet_address_dpjp' => $resumeKoreksi->wallet_address_dpjp,
                    ],
                ]);
            }

            return redirect()
                ->route('dokter.resume-medis.index')
                ->with('success', 'Koreksi Resume Medis berhasil disimpan.');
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