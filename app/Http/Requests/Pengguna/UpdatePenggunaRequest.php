<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('pengguna');

        return [
            'nip' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'nip')
                    ->ignore($user->id_user, 'id_user'),
            ],

            'nama_lengkap' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user->id_user, 'id_user'),
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
            ],

            'role' => [
                'required',
                'in:Admin,Admisi,Perawat,DPJP,Kepala Ruangan,Kepala Rekam Medis',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.unique' =>
                'NIP ini sudah terdaftar.',

            'email.unique' =>
                'Alamat email ini sudah terdaftar.',
        ];
    }
}