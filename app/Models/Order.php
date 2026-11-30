<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property OrderStatus $status_pesanan
 * @property OrderType $tipe_pesanan
 * @property string $total_harga
 * @property int|null $user_id
 * @property int|null $kasir_id
 */
#[Fillable([
    'kode_pesanan',
    'user_id',
    'kasir_id',
    'nama_pemesan',
    'tipe_pesanan',
    'total_harga',
    'status_pesanan',
    'catatan_pesanan',
])]
class Order extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'kasir_id' => 'integer',
            'tipe_pesanan' => OrderType::class,
            'total_harga' => 'decimal:2',
            'status_pesanan' => OrderStatus::class,
        ];
    }

    public function pemesan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @return HasMany<OrderStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    /**
     * Label status sesuai bahasa aplikasi.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $status = $this->getAttribute('status_pesanan');

            return $status instanceof OrderStatus
                ? $status->label()
                : OrderStatus::from((string) $status)->label();
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status_pesanan', [
            OrderStatus::Selesai->value,
            OrderStatus::Dibatalkan->value,
        ]);
    }

    public function scopeTerminal(Builder $query): Builder
    {
        return $query->whereIn('status_pesanan', [
            OrderStatus::Selesai->value,
            OrderStatus::Dibatalkan->value,
        ]);
    }

    /**
     * Hari ini menurut zona tampilan, bukan zona penyimpanan UTC.
     */
    public function scopeToday(Builder $query): Builder
    {
        $timezone = config('app.display_timezone', 'Asia/Jakarta');
        $today = now($timezone);

        return $query->whereBetween('created_at', [
            $today->copy()->startOfDay()->utc(),
            $today->copy()->endOfDay()->utc(),
        ]);
    }

    /**
     * Definisi pendapatan: pesanan selesai dengan pembayaran lunas (BR-043).
     */
    public function scopeCompletedPaid(Builder $query): Builder
    {
        return $query
            ->where('status_pesanan', OrderStatus::Selesai->value)
            ->whereHas('payment', function (Builder $payment): void {
                $payment->where('status_bayar', PaymentStatus::Lunas->value);
            });
    }
}
