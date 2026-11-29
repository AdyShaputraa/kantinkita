<?php

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockRequest extends FormRequest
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
            'stok' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stok.required' => __('Stok wajib diisi.'),
            'stok.integer' => __('Stok harus berupa bilangan bulat.'),
            'stok.min' => __('Stok tidak boleh negatif.'),
        ];
    }
}
