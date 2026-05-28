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
            'indikasi_dirawat' => ['nullable', 'string'],
            'diagnosa_masuk' => ['nullable', 'string', 'max:255'],
            'ringkasan_riwayat_penyakit' => ['nullable', 'string'],
            'pemeriksaan_fisik' => ['nullable', 'string'],
            'lab_usg_ekg_ctg' => ['nullable', 'string'],
            'alergi' => ['nullable', 'string', 'max:255'],
            'diet' => ['nullable', 'string', 'max:255'],
            'instruksi_edukasi' => ['nullable', 'string'],
            'terapi_selama_dirawat' => ['nullable', 'string'],
            'cara_pulang' => [
                'required',
                'in:Sembuh,Membaik,Pulang atas permintaan sendiri,Meninggal,Pindah rumah sakit'
            ],

            // Diagnosis akhir
            'diagnosis_ids' => ['nullable', 'array'],
            'diagnosis_ids.*' => ['exists:diagnosis,id_diagnosis'],

            // Tindakan medis
            'tindakan_ids' => ['nullable', 'array'],
            'tindakan_ids.*' => ['exists:tindakans,id_tindakan'],

            // Wallet DPJP dari MetaMask
            // Bukti final tetap berasal dari msg.sender di smart contract
            'wallet_address_dpjp' => [
                'nullable',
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

            'wallet_address_dpjp.size' => 'Wallet address DPJP harus berjumlah 42 karakter.',
            'wallet_address_dpjp.regex' => 'Format wallet address DPJP tidak valid.',
        ];
    }
}