<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCpptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'waktu_catatan' => ['required', 'date'],
            'subjektif' => ['required', 'string'],
            'objektif' => ['required', 'string'],
            'asesmen' => ['required', 'string'],
            'plan' => ['required', 'string'],
            'instruksi' => ['nullable', 'string'],

            'tx_hash' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:cppts,tx_hash',
            ],

            'wallet_address_perawat' => [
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
            'waktu_catatan.required' => 'Waktu catatan wajib diisi.',
            'waktu_catatan.date' => 'Format waktu catatan tidak valid.',

            'subjektif.required' => 'Subjektif wajib diisi.',
            'objektif.required' => 'Objektif wajib diisi.',
            'asesmen.required' => 'Asesmen wajib diisi.',
            'plan.required' => 'Plan wajib diisi.',

            'tx_hash.required' => 'Transaction hash wajib dikirim.',
            'tx_hash.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash.regex' => 'Format transaction hash tidak valid.',
            'tx_hash.unique' => 'Transaction hash CPPT sudah pernah tercatat.',

            'wallet_address_perawat.required' => 'Wallet address Perawat wajib dikirim.',
            'wallet_address_perawat.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet_address_perawat.regex' => 'Format wallet address Perawat tidak valid.',
        ];
    }
}