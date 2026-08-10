<?php

namespace App\Http\Requests\Verifikasi;

use Illuminate\Foundation\Http\FormRequest;

class PrepareVerifikasiBlockchainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tahap' => [
                'required',
                'in:karu,krm',
            ],

            'wallet' => [
                'required',
                'string',
                'size:42',
                'regex:/^0x[a-fA-F0-9]{40}$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tahap.required' =>
                'Tahap verifikasi wajib dikirim.',

            'tahap.in' =>
                'Tahap verifikasi tidak valid.',

            'wallet.required' =>
                'Wallet address wajib dikirim.',

            'wallet.size' =>
                'Wallet address harus berjumlah 42 karakter.',

            'wallet.regex' =>
                'Format wallet address tidak valid.',
        ];
    }
}