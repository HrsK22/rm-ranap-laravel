<?php

namespace App\Http\Controllers\KepalaRuangan;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\RekamMedisBlockchain;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan Dashboard Kepala Ruangan.
     */
    public function index(): View
    {
        /** @var User $karu */
        $karu = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | 1. Antrean finalisasi
        |--------------------------------------------------------------------------
        |
        | Rekam Medis:
        | - perawatan sudah selesai;
        | - Resume Medis aktif tersedia;
        | - sudah diverifikasi keseluruhan oleh DPJP;
        | - masih idle;
        | - belum memiliki lock finalisasi.
        |
        */

        $antreanFinalisasi =
            Pendaftaran::query()
                ->where(
                    'status_perawatan',
                    'Selesai'
                )
                ->whereHas(
                    'resumeMedis'
                )
                ->whereHas(
                    'rekamMedisBlockchain',
                    function ($query) {
                        $query
                            ->whereNotNull(
                                'verified_by_dpjp'
                            )
                            ->whereNotNull(
                                'verified_at_dpjp'
                            )
                            ->where(
                                'status_finalisasi',
                                'idle'
                            )
                            ->whereNull(
                                'locked_at'
                            )
                            ->whereNull(
                                'lock_token'
                            );
                    }
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | 2. Sedang diproses
        |--------------------------------------------------------------------------
        |
        | Snapshot sudah disiapkan dan lock sudah dibuat,
        | tetapi transaksi belum berhasil dibroadcast.
        |
        */

        $sedangDiproses =
            RekamMedisBlockchain::query()
                ->where(
                    'status_finalisasi',
                    'processing'
                )
                ->whereNotNull(
                    'verified_by_dpjp'
                )
                ->whereNotNull(
                    'verified_at_dpjp'
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | 3. Menunggu penyelesaian blockchain
        |--------------------------------------------------------------------------
        |
        | Transaction hash sudah tersedia tetapi
        | Rekam Medis belum selesai menjadi finalized.
        |
        */

        $menungguBlockchain =
            RekamMedisBlockchain::query()
                ->where(
                    'status_finalisasi',
                    'submitted'
                )
                ->whereNotNull(
                    'tx_hash'
                )
                ->whereNotNull(
                    'tx_submitted_at'
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | 4. Finalisasi oleh Karu bulan ini
        |--------------------------------------------------------------------------
        */

        $finalisasiBulanIni =
            RekamMedisBlockchain::query()
                ->where(
                    'status_finalisasi',
                    'finalized'
                )
                ->where(
                    'finalized_by_karu',
                    $karu->id_user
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

        /*
        |--------------------------------------------------------------------------
        | 5. Status wallet Kepala Ruangan
        |--------------------------------------------------------------------------
        */

        $walletAddress = $karu->wallet_address;

        $walletAktif =
            is_string($walletAddress)
            &&
            preg_match(
                '/^0x[a-fA-F0-9]{40}$/',
                $walletAddress
            ) === 1;

        return view(
            'kepala_ruangan.dashboard',
            compact(
                'karu',
                'antreanFinalisasi',
                'sedangDiproses',
                'menungguBlockchain',
                'finalisasiBulanIni',
                'walletAktif',
                'walletAddress'
            )
        );
    }
}