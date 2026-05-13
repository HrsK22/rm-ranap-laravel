<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginDTO;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    /**
     * Mencoba melakukan autentikasi user.
     */
    public function attemptLogin(LoginDTO $dto): bool
    {
        // Parameter attempt: credentials array, dan boolean remember me (default false disini)
        return Auth::attempt([
            'email' => $dto->email,
            'password' => $dto->password,
        ]);
    }

    /**
     * Memproses logout dan mengamankan session.
     */
    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}