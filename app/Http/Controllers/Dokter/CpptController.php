<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Services\Cppt\CpptService;
use App\Models\Pendaftaran;
use App\Models\Cppt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CpptController extends Controller
{
    public function __construct(
        private CpptService $service
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search');
        // Hanya ambil pasien yang DPJP-nya adalah dokter yang sedang login
        $pendaftarans = $this->service->getPatientsForDpjp(Auth::id(), 10, $search);
        
        return view('dokter.cppt.index', compact('pendaftarans', 'search'));
    }

    public function show(Pendaftaran $pendaftaran)
    {
        // Pastikan Dokter ini berhak melihat pasien ini (mencegah manipulasi URL)
        if ($pendaftaran->id_dpjp !== Auth::id()) {
            abort(403, 'Anda bukan DPJP untuk pasien ini.');
        }

        $pendaftaran->load(['pasien', 'kasur.ruangan']);
        $cppts = $this->service->getHistoryByPendaftaran($pendaftaran->id_pendaftaran);

        return view('dokter.cppt.show', compact('pendaftaran', 'cppts'));
    }

    public function verify(Request $request, Pendaftaran $pendaftaran, Cppt $cppt)
    {
        // Keamanan: Pastikan dokter yang login adalah DPJP pasien tersebut
        if ($pendaftaran->id_dpjp !== Auth::id()) {
            abort(403, 'Aksi ditolak.');
        }

        $success = $this->service->verify($cppt->id_cppt, Auth::id());

        if ($success) {
            return redirect()->route('dokter.cppt.show', $pendaftaran->id_pendaftaran)
                             ->with('success', 'Catatan CPPT berhasil diverifikasi.');
        }

        return redirect()->route('dokter.cppt.show', $pendaftaran->id_pendaftaran)
                         ->with('error', 'Catatan CPPT sudah diverifikasi sebelumnya.');
    }
}