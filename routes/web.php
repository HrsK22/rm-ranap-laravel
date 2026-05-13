<?php

use App\Http\Controllers\Admin\DiagnosisController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\KasurController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\TindakanController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// --- Rute GUEST (Belum Login) ---
Route::middleware('guest')->group(function () {
    // Arahkan root / langsung ke login
    Route::get('/', function () {
        return redirect()->route('login');
    });

    Route::get('/login', [AuthController::class, 'index'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.process');
});

// --- Rute AUTH (Sudah Login) ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Rute Global Dashboard Cadangan
    Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');

    /* 
    |--------------------------------------------------------------------------
    | DUMMY ROUTES UNTUK SIDEBAR
    |--------------------------------------------------------------------------
    | Karena sidebar Anda memanggil fungsi route('admin.dashboard') dll,
    | kita perlu mendaftarkan nama rute tersebut sementara (menuju dashboard.blade.php)
    | agar sistem tidak error (Route not found). Akan diganti dengan controller asli nanti.
    */
    
    // Admin Routes
    Route::prefix('admin')->name('admin.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        /* 
        |--------------------------------------------------------------------------
        | MASTER DATA ROUTES
        |--------------------------------------------------------------------------
        */
        // Route Kelas
        Route::resource('kelas', KelasController::class)->parameters([
            'kelas' => 'kelas' // Memastikan parameter di URL bernama {kelas}
        ]);
        // Route Ruangan
        Route::resource('ruangan', RuanganController::class)->parameters([
            'ruangan' => 'ruangan'
        ]);
        // Route Kasur
        Route::resource('kasur', KasurController::class)->parameters([
            'kasur' => 'kasur'
        ]);
        // Route Diagnosis
        Route::resource('diagnosis', DiagnosisController::class)->parameters([
            'diagnosis' => 'diagnosis'
        ]);
        // Route Tindakan
        Route::resource('tindakan', TindakanController::class)->parameters([
            'tindakan' => 'tindakan'
        ]);
        // Route Pengguna (Akun)
        Route::resource('pengguna', PenggunaController::class)->parameters([
            'pengguna' => 'pengguna'
        ]);
        Route::get('/kamar', function () { return view('dashboard'); })->name('kamar.index');
        Route::get('/ranjang', function () { return view('dashboard'); })->name('ranjang.index');
        Route::get('/kode-icd', function () { return view('dashboard'); })->name('kode-icd.index');
    });

    // Admisi Routes
    Route::prefix('admisi')->name('admisi.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        Route::get('/pasien', function () { return view('dashboard'); })->name('pasien.index');
        Route::get('/rawat-inap', function () { return view('dashboard'); })->name('rawat-inap.index');
    });

    // Dokter Routes
    Route::prefix('dokter')->name('dokter.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        Route::get('/cppt', function () { return view('dashboard'); })->name('cppt.index');
        Route::get('/resume-medis', function () { return view('dashboard'); })->name('resume-medis.index');
    });

    // Otoritas / Kepala Routes
    Route::prefix('otoritas')->name('otoritas.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        Route::get('/verifikasi-resume', function () { return view('dashboard'); })->name('verifikasi-resume.index');
    });
});