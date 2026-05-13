<?php

namespace App\Http\Requests\Diagnosis;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:255', 'unique:diagnosis,kode'],
            'nama_diagnosis' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode ICD wajib diisi.',
            'kode.unique' => 'Kode ICD ini sudah terdaftar dalam sistem.',
            'nama_diagnosis.required' => 'Nama diagnosis/penyakit wajib diisi.',
        ];
    }
}