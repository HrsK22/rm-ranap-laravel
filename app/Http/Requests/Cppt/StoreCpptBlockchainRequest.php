<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCpptBlockchainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tx_hash' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
            ],

            'wallet_address_perawat' => [
                'required',
                'string',
                'size:42',
                'regex:/^0x[a-fA-F0-9]{40}$/',
            ],

            'blockchain_cppt_index' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tx_hash.required' => 'Transaction hash wajib diisi.',
            'tx_hash.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash.regex' => 'Format transaction hash tidak valid.',

            'wallet_address_perawat.required' => 'Wallet address Perawat wajib diisi.',
            'wallet_address_perawat.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet_address_perawat.regex' => 'Format wallet address Perawat tidak valid.',

            'blockchain_cppt_index.required' => 'Index CPPT blockchain wajib diisi.',
            'blockchain_cppt_index.integer' => 'Index CPPT blockchain harus berupa angka.',
            'blockchain_cppt_index.min' => 'Index CPPT blockchain tidak valid.',
        ];
    }
}