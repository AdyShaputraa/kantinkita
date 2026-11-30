<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Qris = 'qris';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => __('Tunai'),
            self::Qris => __('QRIS'),
            self::Transfer => __('Transfer'),
        };
    }
}
