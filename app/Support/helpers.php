<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah tanpa desimal.
     * Contoh: 15000 -> "Rp15.000".
     */
    function rupiah(int|float|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);

        if (app()->getLocale() === 'en') {
            return 'IDR '.number_format($value, 0, '.', ',');
        }

        return 'Rp'.number_format($value, 0, ',', '.');
    }
}

if (! function_exists('local_time')) {
    /**
     * Ubah waktu (default: sekarang, diasumsikan UTC) ke zona tampilan aplikasi.
     * Contoh: "2026-11-25 04:05:00" -> "25 Nov 2026, 11:05".
     */
    function local_time(CarbonInterface|string|null $value = null, string $format = 'd M Y, H:i'): string
    {
        $date = $value instanceof CarbonInterface
            ? $value->copy()
            : Carbon::parse($value ?? 'now', 'UTC');

        return $date
            ->setTimezone(config('app.display_timezone', 'Asia/Jakarta'))
            ->locale(app()->getLocale())
            ->translatedFormat($format);
    }
}

if (! function_exists('local_date')) {
    /**
     * Format tanggal lokal tanpa jam.
     */
    function local_date(CarbonInterface|string|null $value = null, string $format = 'd M Y'): string
    {
        return local_time($value, $format);
    }
}
