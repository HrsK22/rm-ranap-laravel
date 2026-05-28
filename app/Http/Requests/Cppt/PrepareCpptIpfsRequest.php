<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class PrepareCpptIpfsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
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

            // Wallet Perawat dari MetaMask.
            // Dipakai untuk payload IPFS dan dicocokkan dengan akun Laravel.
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

            'wallet_address_perawat.required' => 'Wallet address Perawat wajib dikirim.',
            'wallet_address_perawat.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet_address_perawat.regex' => 'Format wallet address Perawat tidak valid.',
        ];
    }
}