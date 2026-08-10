<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class PrepareCpptBlockchainRequest extends FormRequest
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

            'wallet_address_perawat.required' => 'Wallet address Perawat wajib dikirim.',
            'wallet_address_perawat.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet_address_perawat.regex' => 'Format wallet address Perawat tidak valid.',
        ];
    }
}