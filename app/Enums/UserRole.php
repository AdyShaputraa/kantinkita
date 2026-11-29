<?php

namespace App\Enums;

enum UserRole: string
{
    case Pemesan = 'pemesan';
    case Kasir = 'kasir';
    case Dapur = 'dapur';

    public function label(): string
    {
        return match ($this) {
            self::Pemesan => __('Pemesan'),
            self::Kasir => __('Kasir'),
            self::Dapur => __('Dapur'),
        };
    }
}
