<?php

namespace App\Http\Requests\Ruangan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRuanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_ruangan' => ['required', 'string', 'max:255'],
            'id_kelas' => ['required', 'exists:kelass,id_kelas'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
            'id_kelas.required' => 'Kelas perawatan wajib dipilih.',
            'id_kelas.exists' => 'Kelas perawatan tidak valid.',
        ];
    }
}