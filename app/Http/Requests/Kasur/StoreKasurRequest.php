<?php

namespace App\Http\Requests\Kasur;

use Illuminate\Foundation\Http\FormRequest;

class StoreKasurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor_kasur' => ['required', 'string', 'max:255'],
            'id_ruangan' => ['required', 'exists:ruangans,id_ruangan'],
            'status' => ['required', 'in:Tersedia,Terisi'], 
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_kasur.required' => 'Nomor kasur wajib diisi.',
            'id_ruangan.required' => 'Ruangan wajib dipilih.',
            'id_ruangan.exists' => 'Ruangan tidak valid.',
        ];
    }
}