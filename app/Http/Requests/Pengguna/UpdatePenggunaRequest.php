<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('pengguna'); // Mengambil instance model dari route parameter

        return [
            'nip' => ['required', 'string', 'max:255', 'unique:users,nip,' . $user->id_user . ',id_user'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id_user . ',id_user'],
            'password' => ['nullable', 'string', 'min:8'], // Password opsional saat update
            'role' => ['required', 'in:Admin,Admisi,Perawat,DPJP,Kepala Ruangan,Kepala Rekam Medis'],
            'wallet_address' => ['nullable', 'string', 'max:255', 'unique:users,wallet_address,' . $user->id_user . ',id_user'],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.unique' => 'NIP ini sudah terdaftar.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'wallet_address.unique' => 'Wallet address ini sudah digunakan oleh akun lain.',
        ];
    }
}