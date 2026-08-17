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
         * memiliki CPPT aktif yang perlu diverifikasi,
         * terutama setelah koreksi CPPT.
         */
        $cpptMenunggu = Cppt::query()
            ->where(
                'is_active',
                true
            )
            ->where(function ($query) {
                $query
                    ->whereNull(
                        'verified_by_dpjp'
                    )
                    ->orWhereNull(
                        'verified_at_dpjp'
                    );
            })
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
         * Resume dibuat saat pasien masih berstatus
         * Dirawat. Setelah Resume V1 berhasil disimpan,
         * proses rawat inap berubah menjadi Selesai.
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
         * 4. Rekam Medis yang siap dan masih perlu
         * diverifikasi secara keseluruhan oleh DPJP.
         *
         * Syarat:
         * - rawat inap telah selesai;
         * - Resume Medis aktif tersedia;
         * - terdapat CPPT aktif;
         * - seluruh CPPT aktif telah diverifikasi;
         * - verifikasi Rekam Medis DPJP belum berlaku;
         * - belum masuk proses finalisasi.
         */
        $rekamMedisPerluDiverifikasi =
            Pendaftaran::query()
                ->where(
                    'id_dpjp',
                    $idDpjp
                )
                ->where(
                    'status_perawatan',
                    'Selesai'
                )
                ->whereHas(
                    'resumeMedis'
                )
                ->whereHas(
                    'cppts',
                    function ($query) {
                        $query->where(
                            'is_active',
                            true
                        );
                    }
                )
                ->whereDoesntHave(
                    'cppts',
                    function ($query) {
                        $query
                            ->where(
                                'is_active',
                                true
                            )
                            ->where(function ($verifikasiQuery) {
                                $verifikasiQuery
                                    ->whereNull(
                                        'verified_by_dpjp'
                                    )
                                    ->orWhereNull(
                                        'verified_at_dpjp'
                                    );
                            });
                    }
                )
                ->where(function ($query) {
                    $query
                        ->whereDoesntHave(
                            'rekamMedisBlockchain'
                        )
                        ->orWhereHas(
                            'rekamMedisBlockchain',
                            function ($rekamMedisQuery) {
                                $rekamMedisQuery
                                    ->where(
                                        'status_finalisasi',
                                        'idle'
                                    )
                                    ->whereNull(
                                        'locked_at'
                                    )
                                    ->whereNull(
                                        'verified_by_dpjp'
                                    )
                                    ->whereNull(
                                        'verified_at_dpjp'
                                    );
                            }
                        );
                })
                ->count();

        /*
         * 5. Lima CPPT aktif terbaru yang masih
         * membutuhkan verifikasi individual DPJP.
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
            ->where(function ($query) {
                $query
                    ->whereNull(
                        'verified_by_dpjp'
                    )
                    ->orWhereNull(
                        'verified_at_dpjp'
                    );
            })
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
                'rekamMedisPerluDiverifikasi',
                'cpptTerbaru'
            )
        );
    }
}