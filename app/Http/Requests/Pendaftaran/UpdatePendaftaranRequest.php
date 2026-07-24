<?php

namespace App\Http\Requests\Pendaftaran;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_kasur' => [
                'required',
                'exists:kasurs,id_kasur',
            ],

            'id_dpjp' => [
                'required',
                Rule::exists('users', 'id_user')
                    ->where(function ($query) {
                        $query->where('role', 'DPJP');
                    }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kasur.required' => 'Kasur / Bed wajib dipilih.',
            'id_kasur.exists' => 'Kasur / Bed yang dipilih tidak valid.',

            'id_dpjp.required' => 'Dokter DPJP wajib dipilih.',
            'id_dpjp.exists' => 'Dokter DPJP yang dipilih tidak valid.',
        ];
    }
}