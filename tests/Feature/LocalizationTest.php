<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_required_message_is_in_indonesian(): void
    {
        $validator = Validator::make([], ['nama_menu' => 'required']);

        $this->assertSame('nama menu wajib diisi.', $validator->errors()->first('nama_menu'));
    }

    public function test_date_range_message_is_customized(): void
    {
        $validator = Validator::make(
            ['tanggal_mulai' => '2026-11-25', 'tanggal_akhir' => '2026-11-24'],
            [
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_akhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            ]
        );

        $this->assertSame(
            'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.',
            $validator->errors()->first('tanggal_akhir')
        );
    }

    public function test_locale_is_indonesian_with_english_fallback(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('en', config('app.fallback_locale'));
    }
}
