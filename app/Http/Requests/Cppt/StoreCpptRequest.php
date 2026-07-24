<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCpptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            // Data CPPT
            'waktu_catatan' => ['required', 'date'],
            'subjektif' => ['required', 'string'],
            'objektif' => ['required', 'string'],
            'asesmen' => ['required', 'string'],
            'plan' => ['required', 'string'],
            'instruksi' => ['nullable', 'string'],

            // CID hasil upload IPFS dari prepare-ipfs
            'cid_ipfs' => [
                'required',
                'string',
                'max:255',
            ],

            // Transaction hash hasil submitCPPT() dari MetaMask
            'tx_hash' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:cppts,tx_hash',
            ],

            // Wallet Perawat dari MetaMask
            'wallet_address_perawat' => [
                'required',
                'string',
                'size:42',
                'regex:/^0x[a-fA-F0-9]{40}$/',
            ],

            // Index CPPT di array smart contract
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
            'waktu_catatan.required' => 'Waktu catatan wajib diisi.',
            'waktu_catatan.date' => 'Format waktu catatan tidak valid.',

            'cid_ipfs.required' => 'CID IPFS wajib dikirim.',
            'cid_ipfs.string' => 'CID IPFS tidak valid.',
            'cid_ipfs.max' => 'CID IPFS terlalu panjang.',

            'tx_hash.required' => 'Transaction hash wajib dikirim.',
            'tx_hash.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash.regex' => 'Format transaction hash tidak valid.',
            'tx_hash.unique' => 'Transaction hash CPPT sudah pernah tercatat.',

            'wallet_address_perawat.required' => 'Wallet address Perawat wajib dikirim.',
            'wallet_address_perawat.size' => 'Wallet address harus berjumlah 42 karakter.',
            'wallet_address_perawat.regex' => 'Format wallet address Perawat tidak valid.',

            'blockchain_cppt_index.required' => 'Index CPPT blockchain wajib dikirim.',
            'blockchain_cppt_index.integer' => 'Index CPPT blockchain harus berupa angka.',
            'blockchain_cppt_index.min' => 'Index CPPT blockchain tidak valid.',
        ];
    }
}