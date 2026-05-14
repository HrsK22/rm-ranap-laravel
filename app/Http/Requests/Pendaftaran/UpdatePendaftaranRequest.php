<?php

namespace App\Http\Requests\Pendaftaran;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Asumsi dihandle oleh middleware role admisi
    }

    public function rules(): array
    {
        return [
            'id_kasur' => ['required', 'exists:kasurs,id_kasur'],
            'id_dpjp' => ['required', 'exists:users,id_user'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kasur.required' => 'Kasur / Bed wajib dipilih.',
            'id_dpjp.required' => 'Dokter DPJP wajib dipilih.',
        ];
    }
}