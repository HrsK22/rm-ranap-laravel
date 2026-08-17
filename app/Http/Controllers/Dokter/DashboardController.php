<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\Cppt;
use App\Models\Pendaftaran;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama Dashboard Dokter DPJP.
     */
    public function index()
    {
        $idDpjp = Auth::id();

        /*
         * 1. Total pasien aktif.
         * Hanya pasien milik DPJP yang masih dirawat.
         */
        $totalPasien = Pendaftaran::query()
            ->where(
                'id_dpjp',
                $idDpjp
            )
            ->where(
                'status_perawatan',
                'Dirawat'
            )
            ->count();

        /*
         * 2. Total CPPT aktif yang masih menunggu
         * verifikasi individual oleh DPJP.
         *
         * Pasien Dirawat maupun Selesai tetap dapat
         * memiliki CPPT aktif yang perlu diselesaikan
         * verifikasinya sebelum tahap berikutnya.
         */
        $cpptMenunggu = Cppt::query()
            ->where(
                'is_active',
                true
            )
            ->whereNull(
                'verified_by_dpjp'
            )
            ->whereNull(
                'verified_at_dpjp'
            )
            ->whereHas(
                'pendaftaran',
                function ($query) use ($idDpjp) {
                    $query
                        ->where(
                            'id_dpjp',
                            $idDpjp
                        )
                        ->whereIn(
                            'status_perawatan',
                            [
                                'Dirawat',
                                'Selesai',
                            ]
                        );
                }
            )
            ->count();

        /*
         * 3. Resume Medis yang perlu dibuat.
         *
         * Resume dibuat setelah perawatan pasien
         * dinyatakan selesai.
         */
        $resumePerluDibuat = Pendaftaran::query()
            ->where(
                'id_dpjp',
                $idDpjp
            )
            ->where(
                'status_perawatan',
                'Dirawat'
            )
            ->whereDoesntHave(
                'resumeMedis'
            )
            ->count();

        /*
         * 4. Lima CPPT aktif terbaru yang masih
         * membutuhkan verifikasi DPJP.
         */
        $cpptTerbaru = Cppt::with([
                'pendaftaran.pasien',
                'pendaftaran.kasur.ruangan',
                'pembuat',
            ])
            ->where(
                'is_active',
                true
            )
            ->whereNull(
                'verified_by_dpjp'
            )
            ->whereNull(
                'verified_at_dpjp'
            )
            ->whereHas(
                'pendaftaran',
                function ($query) use ($idDpjp) {
                    $query
                        ->where(
                            'id_dpjp',
                            $idDpjp
                        )
                        ->whereIn(
                            'status_perawatan',
                            [
                                'Dirawat',
                                'Selesai',
                            ]
                        );
                }
            )
            ->orderBy(
                'waktu_catatan',
                'desc'
            )
            ->take(5)
            ->get();

        return view(
            'dokter.dashboard',
            compact(
                'totalPasien',
                'cpptMenunggu',
                'resumePerluDibuat',
                'cpptTerbaru'
            )
        );
    }
}