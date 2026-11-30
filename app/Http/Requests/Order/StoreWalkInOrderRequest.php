<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class StoreWalkInOrderRequest extends StoreOrderRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_pemesan' => trim((string) $this->input('nama_pemesan', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'metode_bayar' => ['required', Rule::in([PaymentMethod::Tunai->value])],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'nama_pemesan.required' => __('Nama pelanggan wajib diisi.'),
            'nama_pemesan.string' => __('Nama pelanggan tidak valid.'),
            'nama_pemesan.max' => __('Nama pelanggan maksimal 100 karakter.'),
        ]);
    }
}
