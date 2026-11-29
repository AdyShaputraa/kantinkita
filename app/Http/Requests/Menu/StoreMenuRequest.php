<?php

namespace App\Http\Requests\Menu;

use App\Enums\MenuCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:100'],
            'kategori' => ['required', Rule::enum(MenuCategory::class)],
            'harga' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'stok' => ['required', 'integer', 'min:0'],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_menu.required' => __('Nama menu wajib diisi.'),
            'nama_menu.max' => __('Nama menu maksimal 100 karakter.'),
            'kategori.required' => __('Kategori wajib dipilih.'),
            'kategori.enum' => __('Kategori tidak valid.'),
            'harga.required' => __('Harga wajib diisi.'),
            'harga.numeric' => __('Harga harus berupa angka.'),
            'harga.gt' => __('Harga harus lebih dari 0.'),
            'harga.max' => __('Harga terlalu besar.'),
            'stok.required' => __('Stok wajib diisi.'),
            'stok.integer' => __('Stok harus berupa bilangan bulat.'),
            'stok.min' => __('Stok tidak boleh negatif.'),
            'aktif.boolean' => __('Status aktif tidak valid.'),
        ];
    }
}
