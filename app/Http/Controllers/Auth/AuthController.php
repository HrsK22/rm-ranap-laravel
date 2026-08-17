<?php

namespace App\Http\Controllers\Auth;

use App\DTOs\Auth\LoginDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Menampilkan halaman form login.
     */
    public function index(): View|RedirectResponse
    {
        // Jika user sudah terautentikasi,
        // arahkan ke dashboard sesuai role.
        if (Auth::check()) {
            return $this->redirectToRoleDashboard();
        }

        return view('auth.login');
    }

    /**
     * Memproses request login.
     */
    public function authenticate(
        LoginRequest $request
    ): RedirectResponse {
        $dto = LoginDTO::fromRequest(
            $request
        );

        if (
            $this->authService
                ->attemptLogin($dto)
        ) {
            // Mencegah serangan Session Fixation.
            $request
                ->session()
                ->regenerate();

            return $this->redirectToRoleDashboard();
        }

        return back()
            ->withErrors([
                'email' =>
                    'Kredensial yang diberikan tidak cocok dengan data kami.',
            ])
            ->onlyInput(
                'email'
            );
    }

    /**
     * Memproses logout dari sistem.
     */
    public function logout(): RedirectResponse
    {
        $this->authService->logout();

        return redirect()
            ->route(
                'login'
            );
    }

    /**
     * Mengarahkan pengguna ke dashboard
     * berdasarkan role masing-masing.
     */
    private function redirectToRoleDashboard(): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        /*
        |--------------------------------------------------------------------------
        | Role otoritas dibedakan menggunakan raw role
        |--------------------------------------------------------------------------
        |
        | Accessor "role" masih memetakan Kepala Ruangan dan
        | Kepala Rekam Medis sebagai "otoritas". Karena sekarang
        | Kepala Ruangan memiliki area sendiri, raw role perlu
        | diperiksa terlebih dahulu.
        |
        */

        $rawRole = $user->getRawRole();

        if (
            $rawRole === 'Kepala Ruangan'
        ) {
            return redirect()
                ->route(
                    'kepala-ruangan.dashboard'
                );
        }

        /*
         * Kepala Rekam Medis sementara tetap menggunakan
         * area Otoritas lama sampai modul audit arsip
         * penggantinya selesai dibuat.
         */
        if (
            $rawRole === 'Kepala Rekam Medis'
        ) {
            return redirect()
                ->route(
                    'kepala-rekam-medis.dashboard'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Role operasional lainnya
        |--------------------------------------------------------------------------
        */

        return match ($user->role) {
            'admin' =>
                redirect()
                    ->route(
                        'admin.dashboard'
                    ),

            'admisi' =>
                redirect()
                    ->route(
                        'admisi.dashboard'
                    ),

            'dokter' =>
                redirect()
                    ->route(
                        'dokter.dashboard'
                    ),

            'perawat' =>
                redirect()
                    ->route(
                        'perawat.dashboard'
                    ),

            default =>
                redirect()
                    ->route(
                        'dashboard'
                    ),
        };
    }
}