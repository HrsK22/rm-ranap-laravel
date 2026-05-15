<?php

namespace App\Http\Controllers\Admisi;

use App\Http\Controllers\Controller;
use App\Models\Pasien;
use App\Models\Pendaftaran;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Admisi.
     */
    public function index()
    {
        // 1. Hitung Total Seluruh Pasien di Database
        $totalPasien = Pasien::count();

        // 2. Hitung Pasien yang statusnya sedang 'Dirawat' saat ini
        $pasienDirawat = Pendaftaran::where('status_perawatan', 'Dirawat')->count();

        // 3. Ambil 5 Pendaftaran Terakhir (untuk tabel ringkasan di dashboard)
        $pendaftaranTerbaru = Pendaftaran::with(['pasien', 'kasur.ruangan'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('admisi.dashboard', compact(
            'totalPasien', 
            'pasienDirawat', 
            'pendaftaranTerbaru'
        ));
    }
}