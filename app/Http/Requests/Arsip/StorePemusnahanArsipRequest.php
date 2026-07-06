<?php

namespace App\Http\Requests\Arsip;

use Illuminate\Foundation\Http\FormRequest;

class StorePemusnahanArsipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Alasan administratif pemusnahan arsip rekam medis
            'alasan' => [
                'required',
                'string',
                'min:10',
                'max:1000',
            ],

            // Transaction hash hasil fungsi musnahkanArsip() dari MetaMask
            'tx_hash_pemusnahan' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:pemusnahan_arsips,tx_hash_pemusnahan',
            ],

            // Wallet Kepala Rekam Medis dari MetaMask
            'wallet_krm' => [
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
            'alasan.required' => 'Alasan pemusnahan arsip wajib diisi.',
            'alasan.string' => 'Alasan pemusnahan arsip tidak valid.',
            'alasan.min' => 'Alasan pemusnahan arsip minimal 10 karakter.',
            'alasan.max' => 'Alasan pemusnahan arsip maksimal 1000 karakter.',

            'tx_hash_pemusnahan.required' => 'Transaction hash pemusnahan arsip wajib dikirim.',
            'tx_hash_pemusnahan.string' => 'Transaction hash pemusnahan arsip tidak valid.',
            'tx_hash_pemusnahan.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash_pemusnahan.regex' => 'Format transaction hash pemusnahan arsip tidak valid.',
            'tx_hash_pemusnahan.unique' => 'Transaction hash pemusnahan arsip sudah pernah tercatat.',

            'wallet_krm.required' => 'Wallet address Kepala Rekam Medis wajib dikirim.',
            'wallet_krm.string' => 'Wallet address Kepala Rekam Medis tidak valid.',
            'wallet_krm.size' => 'Wallet address Kepala Rekam Medis harus berjumlah 42 karakter.',
            'wallet_krm.regex' => 'Format wallet address Kepala Rekam Medis tidak valid.',
        ];
    }
}