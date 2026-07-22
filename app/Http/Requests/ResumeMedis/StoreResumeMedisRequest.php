<?php

namespace App\Http\Requests\ResumeMedis;

use Illuminate\Foundation\Http\FormRequest;

class StoreResumeMedisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            // Data Resume Medis
            'indikasi_dirawat' => ['nullable', 'string'],
            'diagnosa_masuk' => ['nullable', 'string', 'max:5000'],
            'ringkasan_riwayat_penyakit' => ['nullable', 'string'],
            'pemeriksaan_fisik' => ['nullable', 'string'],
            'lab_usg_ekg_ctg' => ['nullable', 'string'],
            'alergi' => ['nullable', 'string', 'max:5000'],
            'diet' => ['nullable', 'string', 'max:5000'],
            'instruksi_edukasi' => ['nullable', 'string'],
            'terapi_selama_dirawat' => ['nullable', 'string'],

            'cara_pulang' => [
                'required',
                'in:Sembuh,Membaik,Pulang atas permintaan sendiri,Meninggal,Pindah rumah sakit',
            ],

            // Diagnosis akhir
            'diagnosis_ids' => ['nullable', 'array'],
            'diagnosis_ids.*' => ['exists:diagnosis,id_diagnosis'],

            // Tindakan medis
            'tindakan_ids' => ['nullable', 'array'],
            'tindakan_ids.*' => ['exists:tindakans,id_tindakan'],

            // CID hasil upload IPFS dari prepare-ipfs
            'cid_ipfs' => [
                'required',
                'string',
                'max:255',
            ],

            // Transaction hash hasil submitResume() dari MetaMask
            'tx_hash' => [
                'required',
                'string',
                'size:66',
                'regex:/^0x[a-fA-F0-9]{64}$/',
                'unique:resume_mediss,tx_hash',
            ],

            // Wallet DPJP dari MetaMask
            'wallet_address_dpjp' => [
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
            'cara_pulang.required' => 'Cara pulang wajib dipilih untuk memulangkan pasien.',
            'cara_pulang.in' => 'Cara pulang tidak valid.',

            'diagnosis_ids.array' => 'Format diagnosis tidak valid.',
            'diagnosis_ids.*.exists' => 'Diagnosis yang dipilih tidak valid.',

            'tindakan_ids.array' => 'Format tindakan tidak valid.',
            'tindakan_ids.*.exists' => 'Tindakan yang dipilih tidak valid.',

            'cid_ipfs.required' => 'CID IPFS wajib dikirim.',
            'cid_ipfs.string' => 'CID IPFS tidak valid.',
            'cid_ipfs.max' => 'CID IPFS terlalu panjang.',

            'tx_hash.required' => 'Transaction hash wajib dikirim.',
            'tx_hash.size' => 'Transaction hash harus berjumlah 66 karakter.',
            'tx_hash.regex' => 'Format transaction hash tidak valid.',
            'tx_hash.unique' => 'Transaction hash Resume Medis sudah pernah tercatat.',

            'wallet_address_dpjp.required' => 'Wallet address DPJP wajib dikirim.',
            'wallet_address_dpjp.size' => 'Wallet address DPJP harus berjumlah 42 karakter.',
            'wallet_address_dpjp.regex' => 'Format wallet address DPJP tidak valid.',
        ];
    }
}