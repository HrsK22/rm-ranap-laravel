<?php

namespace App\Http\Requests\Pendaftaran;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    
    public function rules(): array
    {
        return [
            'id_pasien' => [
                'required',
                'exists:pasiens,id_pasien',
                function ($attribute, $value, $fail) {
                    $sudahDirawat = Pendaftaran::query()
                        ->where('id_pasien', $value)
                        ->where('status_perawatan', 'Dirawat')
                        ->exists();

                    if ($sudahDirawat) {
                        $fail('Pasien ini masih memiliki pendaftaran rawat inap aktif.');
                    }
                },
            ],

            'id_kasur' => [
                'required',
                'exists:kasurs,id_kasur',
            ],

            'id_dpjp' => [
                'required',
                'exists:users,id_user',
            ],

            'tanggal_masuk' => [
                'required',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pasien.required' => 'Pasien wajib dipilih.',
            'id_kasur.required' => 'Kasur / Bed wajib dipilih.',
            'id_dpjp.required' => 'Dokter DPJP wajib dipilih.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'id_kasur.exists' => 'Kasur yang dipilih tidak tersedia.',
            'id_dpjp.exists' => 'Dokter DPJP yang dipilih tidak valid.',
        ];
    }
}