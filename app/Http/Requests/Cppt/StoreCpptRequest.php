<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;

class StoreCpptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'waktu_catatan' => [
                'required',
                'date',
            ],

            'subjektif' => [
                'required',
                'string',
            ],

            'objektif' => [
                'required',
                'string',
            ],

            'asesmen' => [
                'required',
                'string',
            ],

            'plan' => [
                'required',
                'string',
            ],

            'instruksi' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'waktu_catatan.required' =>
                'Waktu catatan wajib diisi.',

            'waktu_catatan.date' =>
                'Format waktu catatan tidak valid.',

            'subjektif.required' =>
                'Subjektif wajib diisi.',

            'subjektif.string' =>
                'Subjektif harus berupa teks.',

            'objektif.required' =>
                'Objektif wajib diisi.',

            'objektif.string' =>
                'Objektif harus berupa teks.',

            'asesmen.required' =>
                'Asesmen wajib diisi.',

            'asesmen.string' =>
                'Asesmen harus berupa teks.',

            'plan.required' =>
                'Plan wajib diisi.',

            'plan.string' =>
                'Plan harus berupa teks.',

            'instruksi.string' =>
                'Instruksi harus berupa teks.',
        ];
    }
}