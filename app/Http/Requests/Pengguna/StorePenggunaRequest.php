<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class StorePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nip' => ['required', 'string', 'max:255', 'unique:users,nip'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:Admin,Admisi,Perawat,DPJP,Kepala Ruangan,Kepala Rekam Medis'],
            'wallet_address' => ['nullable', 'string', 'max:255', 'unique:users,wallet_address'],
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