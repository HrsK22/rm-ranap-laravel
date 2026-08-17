<?php

namespace App\Http\Requests\ResumeMedis;

use Illuminate\Foundation\Http\FormRequest;

class StoreKoreksiResumeMedisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'indikasi_dirawat' => [
                'nullable',
                'string',
            ],

            'diagnosa_masuk' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'ringkasan_riwayat_penyakit' => [
                'nullable',
                'string',
            ],

            'pemeriksaan_fisik' => [
                'nullable',
                'string',
            ],

            'lab_usg_ekg_ctg' => [
                'nullable',
                'string',
            ],

            'alergi' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'diet' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'instruksi_edukasi' => [
                'nullable',
                'string',
            ],

            'terapi_selama_dirawat' => [
                'nullable',
                'string',
            ],

            'cara_pulang' => [
                'required',
                'in:Sembuh,Membaik,Pulang atas permintaan sendiri,Meninggal,Pindah rumah sakit',
            ],

            'diagnosis_ids' => [
                'nullable',
                'array',
            ],

            'diagnosis_ids.*' => [
                'integer',
                'exists:diagnosis,id_diagnosis',
            ],

            'tindakan_ids' => [
                'nullable',
                'array',
            ],

            'tindakan_ids.*' => [
                'integer',
                'exists:tindakans,id_tindakan',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cara_pulang.required' =>
                'Cara pulang wajib dipilih.',

            'cara_pulang.in' =>
                'Cara pulang tidak valid.',

            'diagnosis_ids.array' =>
                'Format diagnosis tidak valid.',

            'diagnosis_ids.*.integer' =>
                'ID diagnosis harus berupa angka.',

            'diagnosis_ids.*.exists' =>
                'Diagnosis yang dipilih tidak valid.',

            'tindakan_ids.array' =>
                'Format tindakan tidak valid.',

            'tindakan_ids.*.integer' =>
                'ID tindakan harus berupa angka.',

            'tindakan_ids.*.exists' =>
                'Tindakan yang dipilih tidak valid.',
        ];
    }
}