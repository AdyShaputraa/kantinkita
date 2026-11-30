<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['array'],
            'items.*.menu_id' => ['required', 'integer', 'distinct', 'exists:menu_items,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', Rule::in(PaymentMethod::availableValues())],
            'catatan_pesanan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => __('Pilih minimal satu menu.'),
            'items.array' => __('Pilih minimal satu menu.'),
            'items.min' => __('Pilih minimal satu menu.'),
            'items.*.menu_id.required' => __('Menu tidak valid.'),
            'items.*.menu_id.integer' => __('Menu tidak valid.'),
            'items.*.menu_id.distinct' => __('Menu tidak boleh duplikat.'),
            'items.*.menu_id.exists' => __('Menu tidak ditemukan.'),
            'items.*.jumlah.required' => __('Jumlah wajib diisi.'),
            'items.*.jumlah.integer' => __('Jumlah wajib berupa angka.'),
            'items.*.jumlah.min' => __('Jumlah minimal 1.'),
            'metode_bayar.required' => __('Pilih metode pembayaran.'),
            'metode_bayar.in' => __('Metode pembayaran tidak valid.'),
            'catatan_pesanan.string' => __('Catatan tidak valid.'),
            'catatan_pesanan.max' => __('Catatan maksimal 500 karakter.'),
        ];
    }
}
