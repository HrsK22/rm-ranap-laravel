<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCpptBlockchainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'wallet_address_dpjp' => [
                'required',
                'string',
                'size:42',
                'regex:/^0x[a-fA-F0-9]{40}$/',
            ],

            'tx_hash_verif_dpjp' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'wallet_address_dpjp.required' => 'Wallet address DPJP wajib diisi.',
            'wallet_address_dpjp.size' => 'Wallet address DPJP harus berjumlah 42 karakter.',
            'wallet_address_dpjp.regex' => 'Format wallet address DPJP tidak valid.',

            'tx_hash_verif_dpjp.required' => 'Transaction hash verifikasi DPJP wajib diisi.',
            'tx_hash_verif_dpjp.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash_verif_dpjp.regex' => 'Format transaction hash tidak valid.',
        ];
    }
}