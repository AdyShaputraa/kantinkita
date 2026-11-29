<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('nama_lengkap');
        $username = $this->input('username');
        $email = $this->input('email');
        $phone = $this->input('no_kontak');

        $this->merge([
            'nama_lengkap' => is_string($name) ? trim($name) : $name,
            'username' => is_string($username) ? Str::lower(trim($username)) : $username,
            'email' => is_string($email) && trim($email) !== '' ? Str::lower(trim($email)) : null,
            'no_kontak' => is_string($phone) ? (trim($phone) !== '' ? trim($phone) : null) : $phone,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'no_kontak' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'aktif' => ['sometimes', 'boolean'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => __('Nama lengkap wajib diisi.'),
            'nama_lengkap.max' => __('Nama lengkap maksimal 100 karakter.'),
            'username.required' => __('Username wajib diisi.'),
            'username.alpha_dash' => __('Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.'),
            'username.max' => __('Username maksimal 50 karakter.'),
            'username.unique' => __('Username sudah digunakan.'),
            'email.email' => __('Email tidak valid.'),
            'email.max' => __('Email maksimal 255 karakter.'),
            'email.unique' => __('Email sudah digunakan.'),
            'no_kontak.max' => __('Nomor kontak maksimal 20 karakter.'),
            'role.required' => __('Peran wajib dipilih.'),
            'role.enum' => __('Peran tidak valid.'),
            'password.required' => __('Kata sandi wajib diisi.'),
            'password.min' => __('Kata sandi minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi kata sandi tidak cocok.'),
        ];
    }
}
