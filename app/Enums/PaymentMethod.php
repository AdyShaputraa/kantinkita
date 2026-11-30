<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Midtrans = 'midtrans';

    // Nilai lama dipertahankan agar data historis tetap dapat dibaca.
    case Qris = 'qris';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => __('Tunai'),
            self::Midtrans => __('Midtrans'),
            self::Qris => __('QRIS'),
            self::Transfer => __('Transfer'),
        };
    }

    /**
     * Metode yang boleh dipilih pada form pesanan baru.
     *
     * @return array<int, self>
     */
    public static function available(): array
    {
        return [self::Tunai, self::Midtrans];
    }

    /**
     * Metode yang boleh dipilih kasir pada pesanan walk-in.
     *
     * @return array<int, self>
     */
    public static function cashOnly(): array
    {
        return [self::Tunai];
    }

    /**
     * @return array<int, string>
     */
    public static function availableValues(): array
    {
        return array_map(static fn (self $method): string => $method->value, self::available());
    }

    public function isManual(): bool
    {
        return $this === self::Tunai;
    }

    public function isAutomatic(): bool
    {
        return $this === self::Midtrans;
    }
}
