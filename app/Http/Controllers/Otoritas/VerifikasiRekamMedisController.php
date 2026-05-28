<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use App\Http\Requests\Verifikasi\StoreVerifikasiRequest;
use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use Illuminate\Http\Request;

class VerifikasiRekamMedisController extends Controller
{
    public function __construct(
        private VerifikasiRekamMedisService $verifikasiService
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search');

        $pendaftarans = $this->verifikasiService->getPaginatedList(10, $search);

        return view('otoritas.verifikasi_resume.index', compact('pendaftarans', 'search'));
    }

    public function show(Pendaftaran $pendaftaran)
    {
        $pendaftaran->load([
            'pasien',
            'dpjp',
            'kasur.ruangan',
            'cppts.pembuat',
            'cppts.verifikator',
            'resumeMedis.diagnosis',
            'resumeMedis.tindakan',
            'rekamMedisBlockchain',
        ]);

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
    public function storeBlockchain(StoreVerifikasiRequest $request, Pendaftaran $pendaftaran)
    {
        try {
            $dto = VerifikasiRekamMedisDTO::fromRequest($request);

            $this->verifikasiService->storeBlockchainData($dto);

            $message = $request->validated('tahap') === 'karu'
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
                'message' => 'Gagal menyimpan data transaksi blockchain.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}