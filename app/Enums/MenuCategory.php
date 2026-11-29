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
            self::MakananUtama => 'Makanan Utama',
            self::Camilan => 'Camilan',
            self::Minuman => 'Minuman',
        };
    }
}
