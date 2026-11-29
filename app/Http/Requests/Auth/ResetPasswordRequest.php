<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => __('Token reset wajib diisi.'),
            'email.required' => __('Email wajib diisi.'),
            'email.email' => __('Email tidak valid.'),
            'email.max' => __('Email maksimal 255 karakter.'),
            'password.required' => __('Kata sandi baru wajib diisi.'),
            'password.min' => __('Kata sandi minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi kata sandi baru tidak cocok.'),
        ];
    }
}
