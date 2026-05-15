<?php

namespace App\Http\Controllers\Perawat;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Cppt;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Perawat.
     */
    public function index()
    {
        // 1. Hitung total pasien yang sedang dirawat saat ini
        $pasienDirawat = Pendaftaran::where('status_perawatan', 'Dirawat')->count();

        // 2. Hitung jumlah CPPT yang dibuat oleh perawat ini khusus HARI INI
        $cpptHariIni = Cppt::where('id_user', Auth::id())
            ->whereDate('waktu_catatan', Carbon::today())
            ->count();

        // 3. Ambil 5 Pasien Rawat Inap (Dirawat) yang paling baru masuk
        $pasienTerbaru = Pendaftaran::with(['pasien', 'kasur.ruangan'])
            ->where('status_perawatan', 'Dirawat')
            ->orderBy('tanggal_masuk', 'desc')
            ->take(5)
            ->get();

        return view('perawat.dashboard', compact(
            'pasienDirawat', 
            'cpptHariIni', 
            'pasienTerbaru'
        ));
    }
}