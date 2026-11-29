<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class FormattingTest extends TestCase
{
    public function test_rupiah_formats_without_decimals_and_uses_dot_separator(): void
    {
        $this->assertSame('Rp15.000', rupiah(15000));
        $this->assertSame('Rp1.234.567', rupiah(1234567));
        $this->assertSame('Rp0', rupiah(null));
    }

    public function test_rupiah_uses_idr_format_in_english(): void
    {
        app()->setLocale('en');

        $this->assertSame('IDR 15,000', rupiah(15000));
        $this->assertSame('IDR 1,234,567', rupiah(1234567));
    }

    public function test_local_time_uses_active_locale_month_names(): void
    {
        app()->setLocale('en');

        $this->assertSame('25 May 2026, 11:05', local_time('2026-05-25 04:05:00'));
    }

    public function test_local_time_converts_utc_to_jakarta(): void
    {
        $this->assertSame('25 Nov 2026, 11:05', local_time('2026-11-25 04:05:00'));
        $this->assertSame('25 Nov 2026', local_date('2026-11-25 04:05:00'));
    }

    public function test_local_time_accepts_carbon_instances(): void
    {
        $utc = Carbon::parse('2026-11-24 23:30:00', 'UTC');

        $this->assertSame('25 Nov 2026, 06:30', local_time($utc));
    }

    public function test_application_stores_time_in_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', config('app.display_timezone'));
    }
}
