<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCpptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            // 'id_pendaftaran' => ['required', 'exists:pendaftarans,id_pendaftaran'],
            'waktu_catatan' => ['required', 'date'],
            'subjektif' => ['nullable', 'string'],
            'objektif' => ['nullable', 'string'],
            'asesmen' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'instruksi' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'waktu_catatan.required' => 'Waktu catatan wajib diisi.',
        ];
    }
}