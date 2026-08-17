<?php

namespace App\Http\Requests\Cppt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreKoreksiCpptRequest extends FormRequest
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
                'nullable',
                'string',
            ],

            'objektif' => [
                'nullable',
                'string',
            ],

            'asesmen' => [
                'nullable',
                'string',
            ],

            'plan' => [
                'nullable',
                'string',
            ],

            'instruksi' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function withValidator(
        Validator $validator
    ): void {
        $validator->after(
            function (Validator $validator) {
                $fields = [
                    'subjektif',
                    'objektif',
                    'asesmen',
                    'plan',
                    'instruksi',
                ];

                $hasContent = collect($fields)
                    ->contains(
                        fn (string $field) =>
                            filled(
                                $this->input($field)
                            )
                    );

                if (!$hasContent) {
                    $validator
                        ->errors()
                        ->add(
                            'cppt',
                            'Minimal salah satu bagian CPPT koreksi wajib diisi.'
                        );
                }
            }
        );
    }

    public function messages(): array
    {
        return [
            'waktu_catatan.required' =>
                'Waktu catatan wajib diisi.',

            'waktu_catatan.date' =>
                'Waktu catatan tidak valid.',

            'subjektif.string' =>
                'Subjektif harus berupa teks.',

            'objektif.string' =>
                'Objektif harus berupa teks.',

            'asesmen.string' =>
                'Asesmen harus berupa teks.',

            'plan.string' =>
                'Plan harus berupa teks.',

            'instruksi.string' =>
                'Instruksi harus berupa teks.',
        ];
    }
}