<?php

use App\Http\Controllers\Admin\DiagnosisController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\KasurController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\TindakanController;
use App\Http\Controllers\Admisi\PasienController;
use App\Http\Controllers\Admisi\PendaftaranController;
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
    });

    // Admisi Routes
    Route::prefix('admisi')->name('admisi.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        // Route Pasien
        Route::resource('pasien', PasienController::class)->parameters([
            'pasien' => 'pasien'
        ]);
        // Route Pendaftaran
        Route::patch('pendaftaran/{pendaftaran}/cancel', [PendaftaranController::class, 'cancel'])
             ->name('pendaftaran.cancel');
        Route::resource('pendaftaran', PendaftaranController::class)->parameters([
            'pendaftaran' => 'pendaftaran'
        ]);
    });

    // Perawat Routes (Ditambahkan sesuai Use Case)
    Route::prefix('perawat')->name('perawat.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
        
        // Route khusus CPPT Perawat (Nested Resource: pendaftaran -> cppt)
        Route::get('cppt', [App\Http\Controllers\Perawat\CpptController::class, 'index'])->name('cppt.index');
        Route::get('cppt/{pendaftaran}', [App\Http\Controllers\Perawat\CpptController::class, 'show'])->name('cppt.show');
        Route::get('cppt/{pendaftaran}/create', [App\Http\Controllers\Perawat\CpptController::class, 'create'])->name('cppt.create');
        // PASTIKAN BARIS INI ADA DAN MENGGUNAKAN POST
        Route::post('cppt/{pendaftaran}', [App\Http\Controllers\Perawat\CpptController::class, 'store'])->name('cppt.store');
        Route::get('cppt/{pendaftaran}/edit/{cppt}', [App\Http\Controllers\Perawat\CpptController::class, 'edit'])->name('cppt.edit');
        Route::put('cppt/{pendaftaran}/update/{cppt}', [App\Http\Controllers\Perawat\CpptController::class, 'update'])->name('cppt.update');
    });

    // Dokter Routes
    Route::prefix('dokter')->name('dokter.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
    });

    // Otoritas / Kepala Routes
    Route::prefix('otoritas')->name('otoritas.')->group(function() {
        Route::get('/dashboard', function () { return view('dashboard'); })->name('dashboard');
    });
});