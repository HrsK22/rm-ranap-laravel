<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\DTOs\Auth\LoginDTO;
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
        // Jika user sudah terautentikasi, lempar ke routing dinamis berdasarkan role
        if (Auth::check()) {
            return $this->redirectToRoleDashboard();
        }

        return view('auth.login');
    }

    /**
     * Memproses request login.
     */
    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $dto = LoginDTO::fromRequest($request);

        if ($this->authService->attemptLogin($dto)) {
            // Mencegah serangan Session Fixation
            $request->session()->regenerate();

            return $this->redirectToRoleDashboard();
        }

        // Jika gagal, kembalikan ke halaman login dengan error di field email
        return back()->withErrors([
            'email' => 'Kredensial yang diberikan tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    /**
     * Memproses logout dari sistem.
     */
    public function logout(): RedirectResponse
    {
        $this->authService->logout();

        return redirect()->route('login');
    }

    /**
     * Private helper untuk mengarahkan user ke dashboard sesuai rolenya
     */
    private function redirectToRoleDashboard(): RedirectResponse
    {
        $role = Auth::user()->role; // Ini akan menghasilkan 'admin', 'admisi', dll berkat Accessor di Model

        return match($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'admisi' => redirect()->route('admisi.dashboard'),
            'dokter' => redirect()->route('dokter.dashboard'),
            'perawat' => redirect()->route('perawat.dashboard'),
            'otoritas' => redirect()->route('otoritas.dashboard'),
            default => redirect()->route('dashboard'),
        };
    }
}