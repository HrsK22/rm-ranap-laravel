<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Services\Ipfs\IpfsService;
use App\Services\Verifikasi\VerifikasiRekamMedisService;
use App\Http\Requests\Verifikasi\StoreVerifikasiRequest;
use App\DTOs\Verifikasi\VerifikasiRekamMedisDTO;
use Illuminate\Http\Request;

class VerifikasiRekamMedisController extends Controller
{
    public function __construct(
        private VerifikasiRekamMedisService $verifikasiService,
        private IpfsService $ipfsService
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
            'rekamMedisBlockchain'
        ]);

        return view('otoritas.verifikasi_resume.show', compact('pendaftaran'));
    }

    // Endpoint API Internal: Meng-generate Data Utuh ke IPFS (Khusus Karu)
    public function generateIpfs(Pendaftaran $pendaftaran)
    {
        try {
            // Merakit payload via Service
            $payload = $this->verifikasiService->generateIpfsPayload($pendaftaran);
            
            // Upload ke Pinata via IpfsService
            $cid = $this->ipfsService->uploadJson($payload, "RM_".$pendaftaran->no_registrasi);
            
            return response()->json(['success' => true, 'cid' => $cid]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Endpoint API Internal: Menyimpan hasil eksekusi Blockchain ke MySQL
    public function storeBlockchain(StoreVerifikasiRequest $request, Pendaftaran $pendaftaran)
    {
        $dto = VerifikasiRekamMedisDTO::fromRequest($request);
        $this->verifikasiService->storeBlockchainData($dto);
        
        session()->flash('success', 'Dokumen Rekam Medis berhasil diverifikasi dan dikunci ke Blockchain!');

        return response()->json(['success' => true]);
    }
}