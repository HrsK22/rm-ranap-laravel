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
            'cid_ipfs' => ['nullable', 'string'],
            'tx_hash' => ['required', 'string'],
            'wallet' => ['required', 'string'],
        ];
    }
}