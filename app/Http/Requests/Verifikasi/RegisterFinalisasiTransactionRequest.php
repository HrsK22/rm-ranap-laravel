<?php

namespace App\Http\Requests\Verifikasi;

use Illuminate\Foundation\Http\FormRequest;

class RegisterFinalisasiTransactionRequest extends FormRequest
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

            'tx_hash' => [
                'required',
                'string',
                'regex:/^0x[a-fA-F0-9]{64}$/',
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

            'tx_hash.required' =>
                'Transaction hash finalisasi wajib tersedia.',

            'tx_hash.regex' =>
                'Transaction hash finalisasi tidak valid.',
        ];
    }
}