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
                ->contains(
                    fn (string $field) => filled($this->input($field))
                );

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

            'tx_hash.required' => 'Transaction hash koreksi wajib dikirim.',
            'tx_hash.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash.regex' => 'Format transaction hash koreksi tidak valid.',
            'tx_hash.unique' => 'Transaction hash koreksi sudah pernah tercatat.',

            'wallet_address_perawat.required' => 'Wallet address Perawat wajib dikirim.',
            'wallet_address_perawat.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet_address_perawat.regex' => 'Format wallet address Perawat tidak valid.',

            'subjektif.string' => 'Subjektif harus berupa teks.',
            'objektif.string' => 'Objektif harus berupa teks.',
            'asesmen.string' => 'Asesmen harus berupa teks.',
            'plan.string' => 'Plan harus berupa teks.',
            'instruksi.string' => 'Instruksi harus berupa teks.',
        ];
    }
}