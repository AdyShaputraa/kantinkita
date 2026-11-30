<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Menunggu = 'menunggu';
    case Lunas = 'lunas';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => __('Menunggu'),
            self::Lunas => __('Lunas'),
            self::Dibatalkan => __('Dibatalkan'),
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Lunas, self::Dibatalkan], true);
    }
}
