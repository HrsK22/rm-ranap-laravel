<?php

namespace App\Http\Requests\Pasien;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pasien = $this->route('pasien');

        return [
            'nik' => ['required', 'string', 'size:16', 'unique:pasiens,nik,' . $pasien->id_pasien . ',id_pasien'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'tanggal_lahir' => ['nullable', 'date'],
            'agama' => ['nullable', 'in:Islam,Katholik,Kristen,Hindu,Budha,Lainnya'],
            'alamat' => ['nullable', 'string'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.unique' => 'NIK ini sudah terdaftar atas nama pasien lain.',
            'nik.size' => 'NIK harus berisi tepat 16 digit.',
        ];
    }
}