<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property PaymentMethod $metode_bayar
 * @property PaymentStatus $status_bayar
 * @property Carbon|null $waktu_bayar
 * @property string|null $midtrans_payment_type
 * @property string|null $midtrans_transaction_status
 * @property Carbon|null $snap_expires_at
 */
#[Fillable([
    'order_id',
    'metode_bayar',
    'status_bayar',
    'waktu_bayar',
    'midtrans_order_id',
    'midtrans_transaction_id',
    'midtrans_payment_type',
    'midtrans_transaction_status',
    'midtrans_fraud_status',
    'midtrans_status_code',
    'snap_token',
    'snap_redirect_url',
    'snap_expires_at',
])]
class Payment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'metode_bayar' => PaymentMethod::class,
            'status_bayar' => PaymentStatus::class,
            'waktu_bayar' => 'datetime',
            'snap_expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<PaymentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function isMidtrans(): bool
    {
        return $this->metode_bayar === PaymentMethod::Midtrans;
    }

    public function midtransChannelLabel(): ?string
    {
        if (! $this->isMidtrans() || $this->midtrans_payment_type === null) {
            return null;
        }

        return match ($this->midtrans_payment_type) {
            'qris' => __('QRIS'),
            'gopay' => __('GoPay'),
            'bank_transfer' => __('Transfer bank / VA'),
            'echannel' => __('Mandiri Bill'),
            'cstore' => __('Gerai retail'),
            'credit_card' => __('Kartu kredit / debit'),
            default => ucfirst(str_replace('_', ' ', $this->midtrans_payment_type)),
        };
    }
}
