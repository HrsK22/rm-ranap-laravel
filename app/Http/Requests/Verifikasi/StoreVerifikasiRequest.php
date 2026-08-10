<?php

namespace App\Http\Requests\Verifikasi;

use Illuminate\Foundation\Http\FormRequest;

class StoreVerifikasiRequest extends FormRequest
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

            'tx_hash' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:riwayat_verifikasi_rekam_medis,tx_hash',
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
            'tahap.required' => 'Tahap verifikasi wajib dikirim.',
            'tahap.in' => 'Tahap verifikasi tidak valid.',

            'tx_hash.required' => 'Transaction hash wajib dikirim.',
            'tx_hash.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash.regex' => 'Format transaction hash tidak valid.',
            'tx_hash.unique' => 'Transaction hash verifikasi sudah pernah tercatat.',

            'wallet.required' => 'Wallet address wajib dikirim.',
            'wallet.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet.regex' => 'Format wallet address tidak valid.',
        ];
    }
}