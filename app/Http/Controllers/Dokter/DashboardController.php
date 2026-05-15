<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Cppt;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Dokter DPJP.
     */
    public function index()
    {
        $idDpjp = Auth::id();

        // 1. Total Pasien Aktif (Hanya milik DPJP ini yang statusnya 'Dirawat')
        $totalPasien = Pendaftaran::where('id_dpjp', $idDpjp)
            ->where('status_perawatan', 'Dirawat')
            ->count();

        // 2. Total CPPT Menunggu Verifikasi
        // CPPT yang belum diverifikasi, dari pasien yang masih dirawat oleh DPJP ini
        $cpptMenunggu = Cppt::whereNull('verified_by')
            ->whereHas('pendaftaran', function($query) use ($idDpjp) {
                $query->where('id_dpjp', $idDpjp)
                      ->where('status_perawatan', 'Dirawat');
            })
            ->count();

        // 3. Resume Medis yang Perlu Dibuat
        // Pasien aktif milik DPJP ini yang BELUM dibuatkan Resume Medis
        $resumePerluDibuat = Pendaftaran::where('id_dpjp', $idDpjp)
            ->where('status_perawatan', 'Dirawat')
            ->doesntHave('resumeMedis')
            ->count();

        // 4. Tabel Prioritas: 5 CPPT Terakhir yang butuh verifikasi
        $cpptTerbaru = Cppt::with(['pendaftaran.pasien', 'pendaftaran.kasur.ruangan', 'pembuat'])
            ->whereNull('verified_by')
            ->whereHas('pendaftaran', function($query) use ($idDpjp) {
                $query->where('id_dpjp', $idDpjp)
                      ->where('status_perawatan', 'Dirawat');
            })
            ->orderBy('waktu_catatan', 'desc')
            ->take(5)
            ->get();

        return view('dokter.dashboard', compact(
            'totalPasien', 
            'cpptMenunggu', 
            'resumePerluDibuat', 
            'cpptTerbaru'
        ));
    }
}