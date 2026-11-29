<?php

namespace App\Enums;

enum MenuCategory: string
{
    case MakananUtama = 'makanan_utama';
    case Camilan = 'camilan';
    case Minuman = 'minuman';

    public function label(): string
    {
        return match ($this) {
            self::MakananUtama => __('Makanan Utama'),
            self::Camilan => __('Camilan'),
            self::Minuman => __('Minuman'),
        };
    }
}
