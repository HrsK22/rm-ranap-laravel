<?php


use App\Http\Controllers\Admin\DiagnosisController;
use App\Http\Controllers\Admin\KasurController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Admin\TindakanController;
use App\Http\Controllers\Admisi\PasienController;
use App\Http\Controllers\Admisi\PendaftaranController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dokter\CpptController as DokterCpptController;
use App\Http\Controllers\Dokter\ResumeMedisController;
use App\Http\Controllers\Otoritas\VerifikasiRekamMedisController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admisi\DashboardController as AdmisiDashboardController;
use App\Http\Controllers\Perawat\CpptController as PerawatCpptController;
use App\Http\Controllers\Dokter\DashboardController as DokterDashboardController;
use App\Http\Controllers\Perawat\DashboardController as PerawatDashboardController;
use App\Http\Controllers\Otoritas\DashboardController as OtoritasDashboardController;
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
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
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
        Route::get('/dashboard', [AdmisiDashboardController::class, 'index'])->name('dashboard');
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
        Route::get('/dashboard', [PerawatDashboardController::class, 'index'])->name('dashboard');
        
        // Route khusus CPPT Perawat
        Route::get('cppt', [PerawatCpptController::class, 'index'])->name('cppt.index');
        Route::get('cppt/{pendaftaran}', [PerawatCpptController::class, 'show'])->name('cppt.show');
        Route::get('cppt/{pendaftaran}/create', [PerawatCpptController::class, 'create'])->name('cppt.create');

        Route::post('cppt/{pendaftaran}/prepare-ipfs', [PerawatCpptController::class, 'prepareIpfs'])
            ->name('cppt.prepare-ipfs');

        /*
        * Membersihkan CID IPFS sementara apabila transaksi
        * MetaMask dibatalkan atau transaksi blockchain gagal.
        */
        Route::post('cppt/{pendaftaran}/cleanup-ipfs', [PerawatCpptController::class, 'cleanupPreparedIpfs'])
            ->name('cppt.cleanup-ipfs');

        Route::post('cppt/{pendaftaran}', [PerawatCpptController::class, 'store'])
            ->name('cppt.store');

        // Route Koreksi CPPT
        Route::get('cppt/{cppt}/koreksi', [PerawatCpptController::class, 'koreksi'])
            ->name('cppt.koreksi');

        Route::post('cppt/{cppt}/koreksi/prepare-ipfs', [PerawatCpptController::class, 'prepareKoreksiIpfs'])
            ->name('cppt.koreksi.prepare-ipfs');

        /*
        * Membersihkan CID IPFS koreksi baru yang masih sementara.
        * CID CPPT asal tidak ikut di-unpin.
        */
        Route::post('cppt/{cppt}/koreksi/cleanup-ipfs', [PerawatCpptController::class, 'cleanupPreparedKoreksiIpfs'])
            ->name('cppt.koreksi.cleanup-ipfs');

        Route::post('cppt/{cppt}/koreksi', [PerawatCpptController::class, 'storeKoreksi'])
            ->name('cppt.koreksi.store');
    });

    // Dokter Routes
    Route::prefix('dokter')->name('dokter.')->group(function() {
        Route::get('/dashboard', [DokterDashboardController::class, 'index'])->name('dashboard');

        // Rute untuk Modul Verifikasi CPPT
        Route::get('cppt', [DokterCpptController::class, 'index'])->name('cppt.index');
        Route::get('cppt/{pendaftaran}', [DokterCpptController::class, 'show'])->name('cppt.show');
        Route::post('cppt/{pendaftaran}/verify/{cppt}', [DokterCpptController::class, 'verify'])->name('cppt.verify');
        
        // Route Kelola Resume Medis
        Route::get('resume-medis', [ResumeMedisController::class, 'index'])
            ->name('resume-medis.index');

        Route::get('resume-medis/{pendaftaran}/create', [ResumeMedisController::class, 'create'])
            ->name('resume-medis.create');

        Route::post('resume-medis/{pendaftaran}/prepare-ipfs', [ResumeMedisController::class, 'prepareIpfs'])
            ->name('resume-medis.prepare-ipfs');

        Route::post('resume-medis/{pendaftaran}/cleanup-ipfs', [ResumeMedisController::class, 'cleanupPreparedIpfs'])
            ->name('resume-medis.cleanup-ipfs');

        Route::post('resume-medis/{pendaftaran}', [ResumeMedisController::class, 'store'])
            ->name('resume-medis.store');

        // Route Koreksi Resume Medis
        Route::get('resume-medis/{resume}/koreksi', [ResumeMedisController::class, 'koreksi'])
            ->name('resume-medis.koreksi');

        Route::post('resume-medis/{resume}/koreksi/prepare-ipfs', [ResumeMedisController::class, 'prepareKoreksiIpfs'])
            ->name('resume-medis.koreksi.prepare-ipfs');

        Route::post('resume-medis/{resume}/koreksi/cleanup-ipfs', [ResumeMedisController::class, 'cleanupPreparedKoreksiIpfs'])
            ->name('resume-medis.koreksi.cleanup-ipfs');

        Route::post('resume-medis/{resume}/koreksi', [ResumeMedisController::class, 'storeKoreksi'])
            ->name('resume-medis.koreksi.store');
    });

    // Route Kepala Ruangan / Kepala Rekam Medis
    Route::prefix('otoritas')->name('otoritas.')->group(function() {
        Route::get('/dashboard', [OtoritasDashboardController::class, 'index'])->name('dashboard');
        
        // Rute Verifikasi Rekam Medis (Blockchain & IPFS)
        Route::get('verifikasi-resume', [VerifikasiRekamMedisController::class, 'index'])
            ->name('verifikasi-resume.index');

        Route::get('verifikasi-resume/{pendaftaran}', [VerifikasiRekamMedisController::class, 'show'])
            ->name('verifikasi-resume.show');

        Route::post('verifikasi-resume/{pendaftaran}/store', [VerifikasiRekamMedisController::class, 'storeBlockchain'])
            ->name('verifikasi-resume.store');


        // Rute Arsip Rekam Medis
        Route::get('arsip', [App\Http\Controllers\Otoritas\ArsipRekamMedisController::class, 'index'])->name('arsip.index');
        Route::get('arsip/pasien/{pasien}', [App\Http\Controllers\Otoritas\ArsipRekamMedisController::class, 'riwayat'])->name('arsip.riwayat');
        Route::get('arsip/dokumen/{pendaftaran}', [App\Http\Controllers\Otoritas\ArsipRekamMedisController::class, 'show'])->name('arsip.show');
    });
});