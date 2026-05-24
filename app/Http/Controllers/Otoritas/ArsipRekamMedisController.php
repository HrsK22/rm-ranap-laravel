<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Services\Arsip\ArsipRekamMedisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ArsipRekamMedisController extends Controller
{
    public function __construct(
        private ArsipRekamMedisService $arsipService
    ) {}

    /**
     * Menampilkan Halaman 1: Daftar Pasien yang punya Arsip.
     */
    public function index(Request $request)
    {
        // Fitur ini khusus untuk Kepala Rekam Medis
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak: Hanya Kepala Rekam Medis yang dapat mengakses Arsip.');
        }

        $search = $request->query('search');
        $pasiens = $this->arsipService->getPaginatedPasienWithArsip(10, $search);

        return view('otoritas.arsip.index', compact('pasiens', 'search'));
    }

    /**
     * Menampilkan Halaman 2: Daftar Riwayat Rawat Inap (Pendaftaran) dari satu Pasien.
     */
    public function riwayat(Pasien $pasien)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak.');
        }

        $riwayats = $this->arsipService->getRiwayatFinalByPasien($pasien->id_pasien);

        return view('otoritas.arsip.riwayat', compact('pasien', 'riwayats'));
    }

    /**
     * Menampilkan Halaman 3: Detail Arsip (Integrasi Web3/IPFS di Frontend).
     */
    public function show(int $idPendaftaran)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(403, 'Akses Ditolak.');
        }

        // Ambil data menggunakan service yang sudah diamankan filter FINALIZED
        $pendaftaran = $this->arsipService->getDetailPendaftaranFinal($idPendaftaran);

        return view('otoritas.arsip.show', compact('pendaftaran'));
    }
}