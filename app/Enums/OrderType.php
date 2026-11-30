<?php

namespace App\Enums;

enum OrderType: string
{
    case Online = 'online';
    case WalkIn = 'walk_in';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online'),
            self::WalkIn => __('Walk-in'),
        };
    }
}
