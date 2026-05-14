<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Services\ResumeMedis\ResumeMedisService;
use App\Http\Requests\ResumeMedis\StoreResumeMedisRequest;
use App\DTOs\ResumeMedis\ResumeMedisDTO;
use App\Models\Pendaftaran;
use App\Models\Diagnosis;
use App\Models\Tindakan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResumeMedisController extends Controller
{
    public function __construct(
        private ResumeMedisService $service
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search');
        
        // Tambahkan 'cppts' ke dalam eager loading
        $query = Pendaftaran::with(['pasien', 'kasur.ruangan', 'cppts'])
            ->where('id_dpjp', Auth::id())
            ->where('status_perawatan', 'Dirawat')
            ->doesntHave('resumeMedis') 
            ->orderBy('tanggal_masuk', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_registrasi', 'like', "%{$search}%")
                  ->orWhereHas('pasien', function ($pq) use ($search) {
                      $pq->where('nama_lengkap', 'like', "%{$search}%")
                         ->orWhere('no_rm', 'like', "%{$search}%");
                  });
            });
        }

        $pendaftarans = $query->paginate(10);
        
        return view('dokter.resume_medis.index', compact('pendaftarans', 'search'));
    }

    public function create(Pendaftaran $pendaftaran)
    {
        // Pastikan Dokter ini berhak melihat pasien ini
        if ($pendaftaran->id_dpjp !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        // PENGECEKAN: Apakah ada CPPT yang belum diverifikasi?
        if ($pendaftaran->cppts()->whereNull('verified_by')->exists()) {
            return redirect()->route('dokter.resume-medis.index')
                             ->with('error', 'Gagal membuka form. Masih terdapat catatan CPPT yang belum Anda verifikasi untuk pasien ini.');
        }

        $pendaftaran->load(['pasien', 'kasur.ruangan']);
        
        // Mengambil semua data master untuk modal pencarian
        $diagnoses = Diagnosis::all();
        $tindakans = Tindakan::all();

        return view('dokter.resume_medis.create', compact('pendaftaran', 'diagnoses', 'tindakans'));
    }

    public function store(StoreResumeMedisRequest $request, Pendaftaran $pendaftaran)
    {
        if ($pendaftaran->id_dpjp !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        // PENGECEKAN LAPIS KEDUA (Mencegah bypass)
        if ($pendaftaran->cppts()->whereNull('verified_by')->exists()) {
            return redirect()->route('dokter.resume-medis.index')
                             ->with('error', 'Gagal menyimpan. Pastikan semua CPPT sudah diverifikasi sebelum memulangkan pasien.');
        }

        $dto = ResumeMedisDTO::fromRequest($request);
        $this->service->create($dto);

        return redirect()->route('dokter.resume-medis.index')
                         ->with('success', 'Resume Medis berhasil disimpan. Status pasien telah menjadi Pulang dan Kasur telah dikosongkan.');
    }
}