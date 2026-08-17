<?php

namespace App\Http\Controllers\KepalaRekamMedis;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class DashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Kepala Rekam Medis.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if (!$user) {
            throw new RuntimeException(
                'Pengguna tidak terautentikasi.'
            );
        }

        if ($user->getRawRole() !== 'Kepala Rekam Medis') {
            abort(
                403,
                'Akses ditolak.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Statistik Arsip
        |--------------------------------------------------------------------------
        |
        | Dashboard Kepala Rekam Medis hanya menampilkan informasi
        | Rekam Medis yang telah berhasil difinalisasi oleh Kepala Ruangan
        | dan tercatat pada blockchain.
        |
        */

        $totalArsip = RekamMedisBlockchain::query()
            ->where(
                'status_finalisasi',
                'finalized'
            )
            ->count();

        $arsipBulanIni = RekamMedisBlockchain::query()
            ->where(
                'status_finalisasi',
                'finalized'
            )
            ->whereNotNull(
                'finalized_at'
            )
            ->whereMonth(
                'finalized_at',
                now()->month
            )
            ->whereYear(
                'finalized_at',
                now()->year
            )
            ->count();

        $arsipHariIni = RekamMedisBlockchain::query()
            ->where(
                'status_finalisasi',
                'finalized'
            )
            ->whereNotNull(
                'finalized_at'
            )
            ->whereDate(
                'finalized_at',
                today()
            )
            ->count();

        $pasienTerarsip = Pendaftaran::query()
            ->whereHas(
                'rekamMedisBlockchain',
                function ($query) {
                    $query->where(
                        'status_finalisasi',
                        'finalized'
                    );
                }
            )
            ->distinct()
            ->count(
                'id_pasien'
            );

        return view(
            'kepala_rekam_medis.dashboard',
            compact(
                'user',
                'totalArsip',
                'arsipBulanIni',
                'arsipHariIni',
                'pasienTerarsip'
            )
        );
    }
}