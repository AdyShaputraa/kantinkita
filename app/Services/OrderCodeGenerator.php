<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;
use RuntimeException;

class OrderCodeGenerator
{
    private const MAX_ATTEMPTS = 3;

    public function generate(): string
    {
        $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $prefix = now($timezone)->format('Ymd');
            $last = Order::query()
                ->where('kode_pesanan', 'like', "KNT-{$prefix}-%")
                // Urutkan panjang lebih dulu agar 1000 tetap di atas 999.
                ->orderByRaw('LENGTH(kode_pesanan) DESC')
                ->orderByDesc('kode_pesanan')
                ->value('kode_pesanan');

            $sequence = $last === null ? 1 : ((int) Str::afterLast($last, '-')) + 1;
            $code = sprintf('KNT-%s-%03d', $prefix, $sequence);

            if (! Order::query()->where('kode_pesanan', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal membuat kode pesanan unik.');
    }
}
