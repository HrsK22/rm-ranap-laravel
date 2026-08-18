<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DiagnosisController;
use App\Http\Controllers\Admin\KasurController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\OtorisasiWalletController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\TindakanController;
use App\Http\Controllers\Admisi\DashboardController as AdmisiDashboardController;
use App\Http\Controllers\Admisi\PasienController;
use App\Http\Controllers\Admisi\PendaftaranController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dokter\CpptController as DokterCpptController;
use App\Http\Controllers\Dokter\DashboardController as DokterDashboardController;
use App\Http\Controllers\Dokter\ResumeMedisController;
use App\Http\Controllers\Dokter\VerifikasiRekamMedisController as DokterVerifikasiRekamMedisController;
use App\Http\Controllers\KepalaRuangan\DashboardController as KepalaRuanganDashboardController;
use App\Http\Controllers\KepalaRuangan\VerifikasiRekamMedisController as KepalaRuanganVerifikasiRekamMedisController;
use App\Http\Controllers\KepalaRekamMedis\DashboardController as KepalaRekamMedisDashboardController;
use App\Http\Controllers\KepalaRekamMedis\ArsipRekamMedisController as KepalaRekamMedisArsipRekamMedisController;
use App\Http\Controllers\Otoritas\ArsipRekamMedisController;
use App\Http\Controllers\Otoritas\DashboardController as OtoritasDashboardController;
use App\Http\Controllers\Otoritas\VerifikasiRekamMedisController;
use App\Http\Controllers\Perawat\CpptController as PerawatCpptController;
use App\Http\Controllers\Perawat\DashboardController as PerawatDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| GUEST
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });

    Route::get(
        '/login',
        [AuthController::class, 'index']
    )->name('login');

    Route::post(
        '/login',
        [AuthController::class, 'authenticate']
    )->name('login.process');
});

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post(
        '/logout',
        [AuthController::class, 'logout']
    )->name('logout');

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/profile',
        [ProfileController::class, 'show']
    )->name('profile.show');

    Route::get(
        '/profile/edit',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::put(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | ADMIN
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')
        ->middleware('role:Admin')
        ->name('admin.')
        ->group(function () {
            Route::get(
                '/dashboard',
                [AdminDashboardController::class, 'index']
            )->name('dashboard');

            Route::resource(
                'kelas',
                KelasController::class
            )->parameters([
                'kelas' => 'kelas',
            ]);

            Route::resource(
                'ruangan',
                RuanganController::class
            )->parameters([
                'ruangan' => 'ruangan',
            ]);

            Route::resource(
                'kasur',
                KasurController::class
            )->parameters([
                'kasur' => 'kasur',
            ]);

            Route::resource(
                'diagnosis',
                DiagnosisController::class
            )->parameters([
                'diagnosis' => 'diagnosis',
            ]);

            Route::resource(
                'tindakan',
                TindakanController::class
            )->parameters([
                'tindakan' => 'tindakan',
            ]);

            Route::resource(
                'pengguna',
                PenggunaController::class
            )->parameters([
                'pengguna' => 'pengguna',
            ]);

            Route::get(
                'otorisasi-wallet',
                [OtorisasiWalletController::class, 'index']
            )->name('otorisasi-wallet.index');

            Route::patch(
                'otorisasi-wallet/{pengajuanWallet}/reject',
                [OtorisasiWalletController::class, 'reject']
            )->name('otorisasi-wallet.reject');

            Route::patch(
                'otorisasi-wallet/{pengajuanWallet}/approve',
                [OtorisasiWalletController::class, 'approve']
            )->name('otorisasi-wallet.approve');

            Route::patch(
                'otorisasi-wallet/{karu}/revoke',
                [OtorisasiWalletController::class, 'revoke']
            )->name('otorisasi-wallet.revoke');
        });

    /*
    |--------------------------------------------------------------------------
    | ADMISI
    |--------------------------------------------------------------------------
    */
    Route::prefix('admisi')
        ->middleware('role:Admisi')
        ->name('admisi.')
        ->group(function () {
            Route::get(
                '/dashboard',
                [AdmisiDashboardController::class, 'index']
            )->name('dashboard');

            Route::resource(
                'pasien',
                PasienController::class
            )->parameters([
                'pasien' => 'pasien',
            ]);

            Route::patch(
                'pendaftaran/{pendaftaran}/cancel',
                [PendaftaranController::class, 'cancel']
            )->name('pendaftaran.cancel');

            /*
             * PendaftaranController tidak memiliki
             * method show() dan destroy().
             */
            Route::resource(
                'pendaftaran',
                PendaftaranController::class
            )
                ->except([
                    'show',
                    'destroy',
                ])
                ->parameters([
                    'pendaftaran' => 'pendaftaran',
                ]);
        });

    /*
    |--------------------------------------------------------------------------
    | PERAWAT
    |--------------------------------------------------------------------------
    */
    Route::prefix('perawat')
        ->middleware('role:Perawat')
        ->name('perawat.')
        ->group(function () {
            Route::get(
                '/dashboard',
                [PerawatDashboardController::class, 'index']
            )->name('dashboard');

            /*
            * Daftar pasien CPPT.
            */
            Route::get(
                'cppt',
                [PerawatCpptController::class, 'index']
            )->name('cppt.index');

            /*
            * Detail riwayat CPPT pasien.
            */
            Route::get(
                'cppt/{pendaftaran}',
                [PerawatCpptController::class, 'show']
            )->name('cppt.show');

            /*
            * Form tambah CPPT.
            */
            Route::get(
                'cppt/{pendaftaran}/create',
                [PerawatCpptController::class, 'create']
            )->name('cppt.create');

            /*
            * Menyimpan CPPT langsung ke MySQL.
            */
            Route::post(
                'cppt/{pendaftaran}',
                [PerawatCpptController::class, 'store']
            )->name('cppt.store');

            /*
            * Form koreksi CPPT.
            */
            Route::get(
                'cppt/{cppt}/koreksi',
                [PerawatCpptController::class, 'koreksi']
            )->name('cppt.koreksi');

            /*
            * Menyimpan versi koreksi CPPT langsung ke MySQL.
            */
            Route::post(
                'cppt/{cppt}/koreksi',
                [PerawatCpptController::class, 'storeKoreksi']
            )->name('cppt.koreksi.store');
        });

    /*
    |--------------------------------------------------------------------------
    | DOKTER / DPJP
    |--------------------------------------------------------------------------
    */
    Route::prefix('dokter')
        ->middleware('role:DPJP')
        ->name('dokter.')
        ->group(function () {
            Route::get(
                '/dashboard',
                [DokterDashboardController::class, 'index']
            )->name('dashboard');

            /*
             * Verifikasi CPPT.
             */
            Route::get(
                'cppt',
                [DokterCpptController::class, 'index']
            )->name('cppt.index');

            Route::get(
                'cppt/{pendaftaran}',
                [DokterCpptController::class, 'show']
            )->name('cppt.show');

            Route::post(
                'cppt/{pendaftaran}/verify/{cppt}',
                [DokterCpptController::class, 'verify']
            )->name('cppt.verify');

            /*
            * Resume Medis.
            */
            Route::get(
                'resume-medis',
                [ResumeMedisController::class, 'index']
            )->name('resume-medis.index');

            Route::get(
                'resume-medis/{pendaftaran}/create',
                [ResumeMedisController::class, 'create']
            )->name('resume-medis.create');

            Route::post(
                'resume-medis/{pendaftaran}',
                [ResumeMedisController::class, 'store']
            )->name('resume-medis.store');

            /*
            * Koreksi Resume Medis.
            */
            Route::get(
                'resume-medis/{resume}/koreksi',
                [ResumeMedisController::class, 'koreksi']
            )->name('resume-medis.koreksi');

            Route::post(
                'resume-medis/{resume}/koreksi',
                [ResumeMedisController::class, 'storeKoreksi']
            )->name('resume-medis.koreksi.store');

            /*
             * Verifikasi Rekam Medis keseluruhan oleh DPJP.
             */
            Route::get(
                'verifikasi-rekam-medis',
                [DokterVerifikasiRekamMedisController::class, 'index']
            )->name('verifikasi-rekam-medis.index');

            Route::get(
                'verifikasi-rekam-medis/{pendaftaran}',
                [DokterVerifikasiRekamMedisController::class, 'show']
            )->name('verifikasi-rekam-medis.show');

            Route::post(
                'verifikasi-rekam-medis/{pendaftaran}/verify',
                [DokterVerifikasiRekamMedisController::class, 'verify']
            )->name('verifikasi-rekam-medis.verify');
        });

    /*
    |--------------------------------------------------------------------------
    | Kepala Ruangan
    |--------------------------------------------------------------------------
    */
    Route::prefix('kepala-ruangan')
        ->middleware('role:Kepala Ruangan')
        ->name('kepala-ruangan.')
        ->group(function () {
            Route::get(
                'dashboard',
                [KepalaRuanganDashboardController::class, 'index']
            )->name('dashboard');

            Route::get(
                'verifikasi-rekam-medis',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'index']
            )->name('verifikasi-rekam-medis.index');

            Route::get(
                'verifikasi-rekam-medis/{pendaftaran}',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'show']
            )->name('verifikasi-rekam-medis.show');

            Route::post(
                'verifikasi-rekam-medis/{pendaftaran}/prepare',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'prepare']
            )->name('verifikasi-rekam-medis.prepare');

            Route::post(
                'verifikasi-rekam-medis/{pendaftaran}/submitted',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'submitted']
            )->name('verifikasi-rekam-medis.submitted');

            Route::post(
                'verifikasi-rekam-medis/{pendaftaran}/finalize',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'finalize']
            )->name('verifikasi-rekam-medis.finalize');

            Route::post(
                'verifikasi-rekam-medis/{pendaftaran}/cancel',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'cancel']
            )->name('verifikasi-rekam-medis.cancel');

            Route::post(
                'verifikasi-rekam-medis/{pendaftaran}/release-failed',
                [KepalaRuanganVerifikasiRekamMedisController::class, 'releaseFailed']
            )->name('verifikasi-rekam-medis.release-failed');
        });

    /*
    |--------------------------------------------------------------------------
    | KEPALA REKAM MEDIS
    |--------------------------------------------------------------------------
    */
    Route::prefix('kepala-rekam-medis')
        ->middleware('role:Kepala Rekam Medis')
        ->name('kepala-rekam-medis.')
        ->group(function () {
            Route::get(
                'dashboard',
                [KepalaRekamMedisDashboardController::class, 'index']
            )->name('dashboard');

            /*
             * Daftar pasien yang memiliki
             * Arsip Rekam Medis finalized.
             */
            Route::get(
                'arsip',
                [KepalaRekamMedisArsipRekamMedisController::class, 'index']
            )->name('arsip.index');

            /*
             * Riwayat Arsip Rekam Medis
             * milik satu pasien.
             */
            Route::get(
                'arsip/pasien/{pasien}',
                [KepalaRekamMedisArsipRekamMedisController::class, 'riwayat']
            )->name('arsip.riwayat');

            /*
             * Detail satu Arsip Rekam Medis.
             */
            Route::get(
                'arsip/dokumen/{idPendaftaran}',
                [KepalaRekamMedisArsipRekamMedisController::class, 'show']
            )->name('arsip.show');

            /*
            * Download PDF Arsip Rekam Medis.
            * Integritas akan divalidasi ulang sebelum PDF dibuat.
            */
            Route::get(
                'arsip/dokumen/{idPendaftaran}/download',
                [KepalaRekamMedisArsipRekamMedisController::class, 'download']
            )->name('arsip.download');
        });

    /*
    |--------------------------------------------------------------------------
    | KEPALA RUANGAN / KEPALA REKAM MEDIS
    |--------------------------------------------------------------------------
    */
    Route::prefix('otoritas')
        ->middleware('role:Kepala Ruangan,Kepala Rekam Medis')
        ->name('otoritas.')
        ->group(function () {
            Route::get(
                '/dashboard',
                [OtoritasDashboardController::class, 'index']
            )->name('dashboard');

            /*
             * Verifikasi Rekam Medis.
             */
            Route::get(
                'verifikasi-resume',
                [VerifikasiRekamMedisController::class, 'index']
            )->name('verifikasi-resume.index');

            Route::get(
                'verifikasi-resume/{pendaftaran}',
                [VerifikasiRekamMedisController::class, 'show']
            )->name('verifikasi-resume.show');

            /*
             * Tahap 1:
             * menyiapkan snapshot CPPT aktif,
             * Resume aktif, serta tx hash Karu
             * jika tahapnya KRM.
             */
            Route::post(
                'verifikasi-resume/{pendaftaran}/prepare-blockchain',
                [VerifikasiRekamMedisController::class, 'prepareBlockchain']
            )->name('verifikasi-resume.prepare-blockchain');

            /*
             * Tahap 2:
             * menyimpan hasil transaksi validasi
             * Karu/KRM ke MySQL.
             */
            Route::post(
                'verifikasi-resume/{pendaftaran}/store',
                [VerifikasiRekamMedisController::class, 'storeBlockchain']
            )->name('verifikasi-resume.store');

            /*
             * Arsip Rekam Medis.
             */
            Route::get(
                'arsip',
                [ArsipRekamMedisController::class, 'index']
            )->name('arsip.index');

            Route::get(
                'arsip/pasien/{pasien}',
                [ArsipRekamMedisController::class, 'riwayat']
            )->name('arsip.riwayat');

            Route::get(
                'arsip/dokumen/{pendaftaran}',
                [ArsipRekamMedisController::class, 'show']
            )->name('arsip.show');
        });
});