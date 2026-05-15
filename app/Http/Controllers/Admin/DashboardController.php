<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Kelas;
use App\Models\Ruangan;
use App\Models\Kasur;
use App\Models\Diagnosis;
use App\Models\Tindakan;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Admin.
     */
    public function index()
    {
        // Menghitung total data dari masing-masing model
        $totalUsers     = User::count();
        $totalKelas     = Kelas::count();
        $totalRuangan   = Ruangan::count();
        $totalKasur     = Kasur::count();
        $totalDiagnosis = Diagnosis::count();
        $totalTindakan  = Tindakan::count();

        // Mengirimkan variabel ke view 'resources/views/admin/dashboard.blade.php'
        return view('admin.dashboard', compact(
            'totalUsers',
            'totalKelas',
            'totalRuangan',
            'totalKasur',
            'totalDiagnosis',
            'totalTindakan'
        ));
    }
}