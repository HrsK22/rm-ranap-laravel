<?php

namespace App\Http\Controllers\Perawat;

use App\DTOs\Cppt\CpptDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cppt\PrepareCpptIpfsRequest;
use App\Http\Requests\Cppt\PrepareKoreksiCpptIpfsRequest;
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

class CpptController extends Controller
{
    public function __construct(
        private readonly CpptService $cpptService,
        private readonly KoreksiCpptService $koreksiCpptService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $pendaftarans = $this->cpptService->getActivePatients(
            10,
            $search !== '' ? $search : null
        );

        return view('perawat.cppt.index', compact(
            'pendaftarans',
            'search'
        ));
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'resumeMedis',
            'rekamMedisBlockchain',
        ]);

        $cppts = $this->cpptService->getHistoryByPendaftaran(
            $pendaftaran->id_pendaftaran
        );

        return view('perawat.cppt.show', compact(
            'pendaftaran',
            'cppts'
        ));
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
     * Tahap 1 CPPT awal:
     * Generate payload CPPT dan upload ke IPFS.
     *
     * Belum menyimpan CPPT ke database.
     */
    public function prepareIpfs(
        PrepareCpptIpfsRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            $dto = CpptDTO::fromRequest($request);

            $data = $this->cpptService->prepareIpfs($dto);

            return response()->json([
                'success' => true,
                'message' => 'Payload CPPT berhasil diupload ke IPFS.',
                'data' => [
                    'no_registrasi' => $data['no_registrasi'],
                    'cid_ipfs' => $data['cid_ipfs'],
                    'wallet_address_perawat' => $dto->wallet_address_perawat,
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
     * Tahap 2 CPPT awal:
     * Simpan CPPT ke database setelah transaksi submitCPPT()
     * berhasil di MetaMask.
     */
    public function store(
        StoreCpptRequest $request,
        Pendaftaran $pendaftaran
    ): RedirectResponse|JsonResponse {
        try {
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

    /**
     * Menampilkan form koreksi CPPT.
     */
    public function koreksi(Cppt $cppt): View|RedirectResponse
    {
        try {
            $cppt->load([
                'pendaftaran.pasien',
                'pendaftaran.dpjp',
                'pendaftaran.kasur.ruangan',
                'pembuat',
                'koreksi',
            ]);

            $this->koreksiCpptService->pastikanCpptSiapDikoreksi($cppt);

            return view('perawat.cppt.koreksi', [
                'cppt' => $cppt,
                'pendaftaran' => $cppt->pendaftaran,
            ]);
        } catch (\Throwable $e) {
            return redirect()
                ->route('perawat.cppt.show', $cppt->id_pendaftaran)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Tahap 1 koreksi CPPT:
     * Membuat JSON koreksi CPPT dan upload ke IPFS.
     *
     * Belum menyimpan data ke MySQL.
     * Setelah CID diterima, JavaScript memanggil MetaMask:
     * koreksiCPPT(noRegistrasi, cpptIndexAsal, cidBaru)
     */
    public function prepareKoreksiIpfs(
        PrepareKoreksiCpptIpfsRequest $request,
        Cppt $cppt
    ): JsonResponse {
        try {
            $cppt->load(['pendaftaran', 'pembuat', 'koreksi']);

            /** @var \App\Models\User $user */
            $user = $request->user();

            $dto = CpptDTO::fromKoreksiRequest($request, $cppt);

            $data = $this->koreksiCpptService->buatDokumenKoreksiIpfs(
                cpptAsal: $cppt,
                dto: $dto,
                user: $user
            );

            return response()->json([
                'success' => true,
                'message' => 'Payload koreksi CPPT berhasil diupload ke IPFS.',
                'data' => [
                    'id_cppt_asal' => $cppt->id_cppt,
                    'no_registrasi' => $cppt->pendaftaran->no_registrasi,
                    'cppt_index_asal' => $cppt->blockchain_cppt_index,
                    'cid_ipfs_asal' => $cppt->cid_ipfs,
                    'cid_ipfs_baru' => $data['cid_ipfs'],
                    'wallet_address_perawat' => $dto->wallet_address_perawat,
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
     * Tahap 2 koreksi CPPT:
     * Menyimpan CPPT koreksi ke MySQL setelah transaksi koreksiCPPT()
     * di smart contract berhasil melalui MetaMask.
     */
    public function storeKoreksi(
        StoreKoreksiCpptBlockchainRequest $request,
        Cppt $cppt
    ): RedirectResponse|JsonResponse {
        try {
            $cppt->load(['pendaftaran', 'koreksi']);

            $dto = CpptDTO::fromKoreksiRequest($request, $cppt);

            $cpptKoreksi = $this->koreksiCpptService->simpanSetelahBlockchain(
                cpptAsal: $cppt,
                dto: $dto,
                cidIpfs: (string) $dto->cid_ipfs,
                txHash: (string) $dto->tx_hash
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Koreksi CPPT berhasil disimpan setelah transaksi blockchain berhasil.',
                    'data' => [
                        'id_cppt' => $cpptKoreksi->id_cppt,
                        'id_cppt_asal' => $cppt->id_cppt,
                        'no_registrasi' => $cppt->pendaftaran->no_registrasi,
                        'cid_ipfs' => $cpptKoreksi->cid_ipfs,
                        'tx_hash' => $cpptKoreksi->tx_hash,
                        'wallet_address_perawat' => $cpptKoreksi->wallet_address_perawat,
                        'blockchain_cppt_index' => $cpptKoreksi->blockchain_cppt_index,
                    ],
                ]);
            }

            return redirect()
                ->route('perawat.cppt.show', $cppt->id_pendaftaran)
                ->with('success', 'Koreksi CPPT berhasil dibuat dan tercatat di blockchain.');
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