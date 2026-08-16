<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $rawRole = $user->getRawRole();

        $rules = [
            'nama_lengkap' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user->id_user, 'id_user'),
            ],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ];

        /*
         * Hanya Kepala Ruangan yang dapat mengajukan
         * wallet baru melalui halaman Profile.
         */
        if ($rawRole === 'Kepala Ruangan') {
            $rules['wallet_address'] = [
                'nullable',
                'string',
                'regex:/^0x[a-fA-F0-9]{40}$/',

                // Wallet tidak boleh sudah aktif pada user lain.
                Rule::unique('users', 'wallet_address')
                    ->ignore($user->id_user, 'id_user'),

                // Wallet tidak boleh sedang diajukan sebagai
                // wallet baru pada pengajuan lain yang masih pending.
                Rule::unique('pengajuan_wallet', 'wallet_baru')
                    ->where(
                        fn ($query) => $query->where(
                            'status',
                            'pending'
                        )
                    ),

                // Wallet baru tidak boleh sama dengan wallet aktif.
                function (
                    string $attribute,
                    mixed $value,
                    \Closure $fail
                ) use ($user) {
                    if (
                        $value !== null &&
                        $user->wallet_address !== null &&
                        strtolower($value) ===
                            strtolower($user->wallet_address)
                    ) {
                        $fail(
                            'Wallet baru harus berbeda dari wallet aktif.'
                        );
                    }
                },
            ];
        } else {
            /*
             * Admin dan role lain tidak boleh mengubah
             * wallet melalui request Profile.
             */
            $rules['wallet_address'] = [
                'prohibited',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' =>
                'Nama lengkap wajib diisi.',

            'email.required' =>
                'Alamat email wajib diisi.',

            'email.email' =>
                'Format alamat email tidak valid.',

            'email.unique' =>
                'Alamat email ini sudah digunakan oleh akun lain.',

            'wallet_address.regex' =>
                'Format wallet address tidak valid.',

            'wallet_address.unique' =>
                'Wallet address ini sudah digunakan atau sedang diajukan.',

            'wallet_address.prohibited' =>
                'Wallet address tidak dapat diubah melalui profil ini.',

            'password.min' =>
                'Password baru minimal 8 karakter.',

            'password.confirmed' =>
                'Konfirmasi password baru tidak sesuai.',
        ];
    }
}