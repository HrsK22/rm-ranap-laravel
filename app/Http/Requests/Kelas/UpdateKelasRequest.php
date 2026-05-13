<?php

namespace App\Http\Requests\Kelas;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Mendapatkan instance model dari route agar bisa di-ignore saat cek unique
        $kelas = $this->route('kela') ?? $this->route('kelas');

        return [
            'nama_kelas' => ['required', 'string', 'max:255', 'unique:kelass,nama_kelas,' . $kelas->id_kelas . ',id_kelas'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas ini sudah terdaftar di sistem.',
        ];
    }
}