<?php

namespace App\Http\Requests\Verifikasi;

use Illuminate\Foundation\Http\FormRequest;

class StoreVerifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tahap' => ['required', 'in:karu,krm'],

            // Transaction hash Ethereum, contoh:
            // 0x97ceb732d4473ebb8cc543a760a2091e2baf2834f58ef790daf6da226ffa7246
            'tx_hash' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
            ],

            // Wallet address Ethereum, contoh:
            // 0x70997970C51812dc3A010C7d01b50e0d17dc79C8
            'wallet' => [
                'required',
                'string',
                'size:42',
                'regex:/^0x[a-fA-F0-9]{40}$/',
            ],
        ];
    }
}