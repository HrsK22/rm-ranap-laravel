<?php

namespace App\Http\Controllers\Otoritas;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Otoritas (Karu & KRM).
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $role = $user->getRawRole();

        $antreanVerifikasi = 0;

        // 1. Logika Smart View: Menghitung Antrean sesuai Peran
        if ($role === 'Kepala Ruangan') {
            // TUGAS KARU: Rawat inap selesai, punya Resume,
            // tetapi belum divalidasi Kepala Ruangan.
            $antreanVerifikasi = Pendaftaran::where(
                    'status_perawatan',
                    'Selesai'
                )
                ->has('resumeMedis')
                ->whereDoesntHave(
                    'rekamMedisBlockchain',
                    function ($query) {
                        $query->whereNotNull(
                            'tx_hash_karu'
                        );
                    }
                )
                ->count();
        } elseif ($role === 'Kepala Rekam Medis') {
            // TUGAS KRM: Rawat inap selesai, punya Resume,
            // sudah divalidasi Karu, tetapi belum difinalisasi KRM.
            $antreanVerifikasi = Pendaftaran::where(
                    'status_perawatan',
                    'Selesai'
                )
                ->has('resumeMedis')
                ->whereHas(
                    'rekamMedisBlockchain',
                    function ($query) {
                        $query
                            ->whereNotNull('tx_hash_karu')
                            ->whereNull('tx_hash_krm');
                    }
                )
                ->count();
        }

        // 2. Statistik Dokumen Terkunci (Finalized) khusus Bulan Ini
        $dokumenTerkunci = RekamMedisBlockchain::whereNotNull('tx_hash_krm')
            ->whereMonth('verified_at_krm', Carbon::now()->month)
            ->whereYear('verified_at_krm', Carbon::now()->year)
            ->count();

        return view('otoritas.dashboard', compact('antreanVerifikasi', 'dokumenTerkunci', 'role', 'user'));
    }
}