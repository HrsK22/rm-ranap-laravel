<?php

namespace App\Http\Controllers\Otoritas;

use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Verifikasi\StoreVerifikasiRequest;
use App\Models\Pendaftaran;
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiRekamMedisController extends Controller
{
    public function __construct(
        private readonly VerifikasiRekamMedisService $verifikasiService
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('search');

        $pendaftarans = $this->verifikasiService->getPaginatedList(10, $search);

        return view('otoritas.verifikasi_resume.index', compact('pendaftarans', 'search'));
    }

    public function show(Pendaftaran $pendaftaran): View|RedirectResponse
    {
        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',

            // Riwayat CPPT, termasuk CPPT lama dan koreksi.
            'cppts.pembuat',
            'cppts.verifikator',
            'cppts.cpptAsal',
            'cppts.koreksi',

            // CPPT aktif untuk kebutuhan tampilan dokumen berjalan.
            'cpptsAktif.pembuat',
            'cpptsAktif.verifikator',

            // Resume aktif.
            'resumeMedis.diagnosis',
            'resumeMedis.tindakan',
            'resumeMedis.resumeAsal',
            'resumeMedis.koreksi',

            // Riwayat Resume, termasuk resume awal dan koreksi.
            'resumeMedisRiwayat.diagnosis',
            'resumeMedisRiwayat.tindakan',
            'resumeMedisRiwayat.resumeAsal',
            'resumeMedisRiwayat.koreksi',

            'rekamMedisBlockchain',
            'pemusnahanArsip',
        ]);

        if ($pendaftaran->rekamMedisBlockchain?->status_blockchain === 'destroyed') {
            return redirect()
                ->route('otoritas.verifikasi-resume.index')
                ->with('error', 'Arsip rekam medis sudah dimusnahkan dan tidak dapat ditampilkan pada halaman verifikasi aktif.');
        }

        return view('otoritas.verifikasi_resume.show', compact('pendaftaran'));
    }

    /**
     * Endpoint API Internal:
     * Menyimpan hasil transaksi validasi Karu / KRM ke MySQL.
     *
     * Catatan:
     * - Tidak upload IPFS.
     * - Tidak menerima cid_ipfs.
     * - Smart contract tetap menjadi sumber kebenaran utama.
     */
    public function storeBlockchain(
        StoreVerifikasiRequest $request,
        Pendaftaran $pendaftaran
    ): JsonResponse {
        try {
            /** @var \App\Models\User|null $user */
            $user = $request->user();

            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terautentikasi.',
                ], 401);
            }

            $pendaftaran->load('rekamMedisBlockchain');

            if ($pendaftaran->rekamMedisBlockchain?->status_blockchain === 'destroyed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen sudah dimusnahkan dan tidak dapat divalidasi kembali.',
                ], 422);
            }

            $tahap = $request->validated('tahap');
            $wallet = $request->validated('wallet');
            $rawRole = $user->getRawRole();

            if ($tahap === 'karu' && $rawRole !== 'Kepala Ruangan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Hanya Kepala Ruangan yang dapat melakukan validasi tahap 1.',
                ], 403);
            }

            if ($tahap === 'krm' && $rawRole !== 'Kepala Rekam Medis') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Hanya Kepala Rekam Medis yang dapat melakukan finalisasi.',
                ], 403);
            }

            if (empty($user->wallet_address)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda belum memiliki wallet address terdaftar.',
                ], 422);
            }

            if (strtolower($user->wallet_address) !== strtolower($wallet)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wallet address tidak sesuai dengan akun yang sedang login.',
                ], 403);
            }

            $dto = VerifikasiRekamMedisDTO::fromRequest($request);

            $this->verifikasiService->storeBlockchainData($dto);

            $message = $tahap === 'karu'
                ? 'Validasi tahap 1 oleh Kepala Ruangan berhasil dicatat.'
                : 'Validasi akhir oleh Kepala Rekam Medis berhasil dicatat.';

            session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}