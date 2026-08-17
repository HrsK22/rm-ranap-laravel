<?php

namespace App\Http\Requests\Verifikasi;

use Illuminate\Foundation\Http\FormRequest;

class LockFinalisasiRekamMedisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->getRawRole()
            === 'Kepala Ruangan';
    }

    public function rules(): array
    {
        return [
            'lock_token' => [
                'required',
                'uuid',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'lock_token.required' =>
                'Lock token finalisasi wajib tersedia.',

            'lock_token.uuid' =>
                'Lock token finalisasi tidak valid.',
        ];
    }
}