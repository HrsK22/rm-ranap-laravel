<?php

namespace App\Http\Requests\Tindakan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTindakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tindakan = $this->route('tindakan');

        return [
            'kode' => ['required', 'string', 'max:255', 'unique:tindakans,kode,' . $tindakan->id_tindakan . ',id_tindakan'],
            'nama_tindakan' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode ICD-9 wajib diisi.',
            'kode.unique' => 'Kode ICD-9 ini sudah terdaftar dalam sistem.',
            'nama_tindakan.required' => 'Nama tindakan medis wajib diisi.',
        ];
    }
}