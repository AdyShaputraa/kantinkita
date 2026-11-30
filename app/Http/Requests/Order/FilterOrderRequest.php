<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('kode')) {
            $this->merge(['kode' => trim((string) $this->input('kode'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'kode' => ['nullable', 'string', 'max:50'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date'],
            'status_pesanan' => ['nullable', Rule::enum(OrderStatus::class)],
            'status_bayar' => ['nullable', Rule::enum(PaymentStatus::class)],
        ];

        if ($this->filled('tanggal_mulai')) {
            $rules['tanggal_akhir'][] = 'after_or_equal:tanggal_mulai';
        }

        return $rules;
    }
}
