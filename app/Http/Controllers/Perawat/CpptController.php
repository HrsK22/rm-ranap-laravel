<?php

namespace App\Http\Controllers\Perawat;

use App\Http\Controllers\Controller;
use App\Services\Cppt\CpptService;
use App\Services\Ipfs\IpfsService;
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use App\Http\Requests\Cppt\StoreCpptRequest;
use App\Http\Requests\Cppt\StoreCpptBlockchainRequest;
use App\DTOs\Cppt\CpptDTO;
use App\Models\Pendaftaran;
use App\Models\Cppt;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CpptController extends Controller
{
    public function __construct(
        private CpptService $service,
        private IpfsService $ipfsService,
        private VerifikasiRekamMedisService $verifikasiService
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search');

        $pendaftarans = $this->service->getActivePatients(10, $search);

        return view('perawat.cppt.index', compact('pendaftarans', 'search'));
    }

    public function show(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load(['pasien', 'dpjp', 'kasur.ruangan']);

        $cppts = $this->service->getHistoryByPendaftaran($pendaftaran->id_pendaftaran);

        return view('perawat.cppt.show', compact('pendaftaran', 'cppts'));
    }

    public function create(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load(['pasien', 'dpjp', 'kasur.ruangan']);

        return view('perawat.cppt.create', compact('pendaftaran'));
    }

    /**
     * Menyimpan CPPT baru.
     *
     * Alur:
     * 1. Perawat mengisi form CPPT.
     * 2. Backend membuat payload JSON CPPT.
     * 3. Backend upload payload ke IPFS.
     * 4. CID IPFS disimpan ke tabel cppts.
     * 5. Frontend melanjutkan transaksi MetaMask ke submitCPPT().
     */
    public function store(StoreCpptRequest $request, Pendaftaran $pendaftaran)
    {
        try {
            $pendaftaran->loadMissing([
                'pasien',
                'dpjp',
                'kasur.ruangan',
                'resumeMedis',
            ]);

            if ($pendaftaran->resumeMedis) {
                $message = 'CPPT tidak dapat ditambahkan karena Resume Medis sudah dibuat.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return back()
                    ->withInput()
                    ->with('error', $message);
            }

            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (! $user) {
                abort(401, 'User tidak terautentikasi.');
            }

            $idUser = (int) $user->getKey();

            $validated = $request->validated();

            $validated['id_pendaftaran'] = $pendaftaran->id_pendaftaran;
            $validated['id_user'] = $idUser;

            $walletAddressPerawat = $request->input('wallet_address_perawat');

            $payload = $this->verifikasiService->generateCpptIpfs(
                pendaftaran: $pendaftaran,
                cpptData: $validated,
                walletAddressPerawat: $walletAddressPerawat
            );

            $cid = $this->ipfsService->uploadJson(
                $payload,
                'CPPT_' . $pendaftaran->no_registrasi . '_' . now()->format('YmdHis')
            );

            $request->merge([
                'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                'id_user' => $idUser,
                'cid_ipfs' => $cid,
                'wallet_address_perawat' => $walletAddressPerawat,
            ]);

            $dto = CpptDTO::fromRequest($request);

            $cppt = $this->service->create($dto);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'CPPT berhasil disimpan dan diupload ke IPFS.',
                    'data' => [
                        'id_cppt' => $cppt->id_cppt,
                        'no_registrasi' => $pendaftaran->no_registrasi,
                        'cid_ipfs' => $cid,
                        'wallet_address_perawat' => $walletAddressPerawat,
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
                    'message' => 'Gagal menyimpan CPPT.',
                    'error' => $e->getMessage(),
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan CPPT: ' . $e->getMessage());
        }
    }

    /**
     * Menyimpan hasil transaksi submitCPPT() dari smart contract ke MySQL.
     *
     * Endpoint ini dipanggil setelah MetaMask berhasil melakukan transaksi.
     */
    public function storeBlockchain(StoreCpptBlockchainRequest $request, Pendaftaran $pendaftaran, Cppt $cppt): JsonResponse
    {
        $validated = $request->validated();

        if ($cppt->id_pendaftaran !== $pendaftaran->id_pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Data CPPT tidak sesuai dengan pendaftaran.',
            ], 422);
        }

        if (empty($cppt->cid_ipfs)) {
            return response()->json([
                'success' => false,
                'message' => 'CPPT belum memiliki CID IPFS.',
            ], 422);
        }

        $cppt->update([
            'tx_hash' => $validated['tx_hash'],
            'wallet_address_perawat' => $validated['wallet_address_perawat'],
            'blockchain_cppt_index' => $validated['blockchain_cppt_index'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data transaksi blockchain CPPT berhasil disimpan.',
        ]);
    }
}