<?php

namespace App\Support;

use App\Models\User;

final class HomePath
{
    public static function for(User $user): string
    {
        return match ($user->roleValue()) {
            'admin' => route('admin.dashboard'),
            'kasir' => route('kasir.dashboard'),
            'dapur' => route('dapur.queue'),
            default => route('catalog.index'),
        };
    }
}
