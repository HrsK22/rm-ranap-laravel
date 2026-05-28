<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Services\Cppt\CpptService;
use App\Http\Requests\Cppt\VerifyCpptBlockchainRequest;
use App\Models\Pendaftaran;
use App\Models\Cppt;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CpptController extends Controller
{
    public function __construct(
        private CpptService $service
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search');

        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user) {
            abort(401, 'User tidak terautentikasi.');
        }

        $idDpjp = (int) $user->getKey();

        $pendaftarans = $this->service->getPatientsForDpjp($idDpjp, 10, $search);

        return view('dokter.cppt.index', compact('pendaftarans', 'search'));
    }

    public function show(Request $request, Pendaftaran $pendaftaran)
    {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user) {
            abort(401, 'User tidak terautentikasi.');
        }

        $idDpjp = (int) $user->getKey();

        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            abort(403, 'Anda bukan DPJP untuk pasien ini.');
        }

        $pendaftaran->load(['pasien', 'kasur.ruangan']);
        $cppts = $this->service->getHistoryByPendaftaran($pendaftaran->id_pendaftaran);

        return view('dokter.cppt.show', compact('pendaftaran', 'cppts'));
    }

    /**
     * Menyimpan hasil transaksi verifyCPPTByDPJP() dari smart contract ke MySQL.
     *
     * Alur:
     * 1. DPJP klik tombol Verifikasi CPPT.
     * 2. Frontend memanggil MetaMask.
     * 3. MetaMask menjalankan verifyCPPTByDPJP(noRegistrasi, blockchainCpptIndex).
     * 4. Setelah transaksi sukses, frontend mengirim wallet_address_dpjp dan tx_hash_verif_dpjp ke endpoint ini.
     * 5. Laravel menyimpan cache hasil verifikasi ke tabel cppts.
     */
    public function verify(
        VerifyCpptBlockchainRequest $request,
        Pendaftaran $pendaftaran,
        Cppt $cppt
    ): JsonResponse {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak terautentikasi.',
            ], 401);
        }

        $idDpjp = (int) $user->getKey();

        if ((int) $pendaftaran->id_dpjp !== $idDpjp) {
            return response()->json([
                'success' => false,
                'message' => 'Aksi ditolak. Anda bukan DPJP untuk pasien ini.',
            ], 403);
        }

        if ((int) $cppt->id_pendaftaran !== (int) $pendaftaran->id_pendaftaran) {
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

        if (empty($cppt->tx_hash) || $cppt->blockchain_cppt_index === null) {
            return response()->json([
                'success' => false,
                'message' => 'CPPT belum tercatat di blockchain oleh Perawat.',
            ], 422);
        }

        if ($cppt->is_verified_dpjp || $cppt->verified_by !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan CPPT sudah diverifikasi sebelumnya.',
            ], 422);
        }

        $validated = $request->validated();

        $success = $this->service->verify(
            idCppt: $cppt->id_cppt,
            idVerifikator: $idDpjp,
            walletAddressDpjp: $validated['wallet_address_dpjp'],
            txHashVerifDpjp: $validated['tx_hash_verif_dpjp']
        );

        if (! $success) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data verifikasi CPPT.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Catatan CPPT berhasil diverifikasi oleh DPJP.',
        ]);
    }
}