<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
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
        $user = $this->user();

        // Akun Google belum punya kata sandi; controller menampilkan pesan khusus.
        if ($user instanceof User && ! $user->hasPassword()) {
            return [];
        }

        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => __('Kata sandi saat ini wajib diisi.'),
            'current_password.current_password' => __('Kata sandi saat ini tidak sesuai.'),
            'password.required' => __('Kata sandi baru wajib diisi.'),
            'password.min' => __('Kata sandi minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi kata sandi baru tidak cocok.'),
        ];
    }
}
