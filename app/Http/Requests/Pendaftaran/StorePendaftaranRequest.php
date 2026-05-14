<?php

namespace App\Http\Requests\Pendaftaran;

use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_pasien' => ['required', 'exists:pasiens,id_pasien'],
            'id_kasur' => ['required', 'exists:kasurs,id_kasur'],
            'id_dpjp' => ['required', 'exists:users,id_user'],
            'tanggal_masuk' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pasien.required' => 'Pasien wajib dipilih.',
            'id_kasur.required' => 'Kasur / Bed wajib dipilih.',
            'id_dpjp.required' => 'Dokter DPJP wajib dipilih.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
        ];
    }
}