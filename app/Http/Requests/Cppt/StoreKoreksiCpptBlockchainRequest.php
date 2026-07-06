<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreKoreksiCpptBlockchainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'waktu_catatan' => ['required', 'date'],

            'subjektif' => ['nullable', 'string'],
            'objektif' => ['nullable', 'string'],
            'asesmen' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'instruksi' => ['nullable', 'string'],

            'cid_ipfs' => ['required', 'string'],

            'tx_hash' => [
                'required',
                'string',
                'regex:/^0x[a-fA-F0-9]{64}$/',
            ],

            'wallet_address_perawat' => [
                'required',
                'string',
                'regex:/^0x[a-fA-F0-9]{40}$/',
            ],

            'blockchain_cppt_index' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $fields = [
                'subjektif',
                'objektif',
                'asesmen',
                'plan',
                'instruksi',
            ];

            $hasContent = collect($fields)
                ->contains(fn (string $field) => filled($this->input($field)));

            if (!$hasContent) {
                $validator->errors()->add(
                    'cppt',
                    'Minimal salah satu bagian CPPT koreksi wajib diisi.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'waktu_catatan.required' => 'Waktu catatan wajib diisi.',
            'waktu_catatan.date' => 'Waktu catatan tidak valid.',

            'cid_ipfs.required' => 'CID IPFS koreksi wajib dikirim.',
            'cid_ipfs.string' => 'CID IPFS koreksi tidak valid.',

            'tx_hash.required' => 'Transaction hash koreksi wajib dikirim.',
            'tx_hash.regex' => 'Format transaction hash koreksi tidak valid.',

            'wallet_address_perawat.required' => 'Wallet address perawat wajib dikirim.',
            'wallet_address_perawat.regex' => 'Format wallet address perawat tidak valid.',

            'blockchain_cppt_index.integer' => 'Index CPPT blockchain harus berupa angka.',
            'blockchain_cppt_index.min' => 'Index CPPT blockchain tidak boleh kurang dari 0.',

            'subjektif.string' => 'Subjektif harus berupa teks.',
            'objektif.string' => 'Objektif harus berupa teks.',
            'asesmen.string' => 'Asesmen harus berupa teks.',
            'plan.string' => 'Plan harus berupa teks.',
            'instruksi.string' => 'Instruksi harus berupa teks.',
        ];
    }
}