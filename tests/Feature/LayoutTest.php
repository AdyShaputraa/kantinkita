<?php

namespace Tests\Feature;

use App\Support\Navigation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    public function test_home_page_uses_guest_layout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Kantin Kita')
            ->assertSee('tanpa antre', false)
            ->assertSee('Laravel 13');
    }

    public function test_styleguide_renders_all_components(): void
    {
        $this->get('/styleguide?role=kasir')
            ->assertOk()
            ->assertSee('Styleguide')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Tersedia')
            ->assertSee('Habis')
            ->assertSee('Belum ada pesanan')
            ->assertSee('Konfirmasi pembatalan');
    }

    public function test_navigation_changes_per_role(): void
    {
        $this->get('/styleguide?role=pemesan')
            ->assertOk()
            ->assertSee('Katalog Menu')
            ->assertSee('Pesanan Saya')
            ->assertDontSee('Laporan Penjualan');

        $this->get('/styleguide?role=dapur')
            ->assertOk()
            ->assertSee('Antrean Dapur')
            ->assertDontSee('Menu &amp; Stok', false);
    }

    public function test_forbidden_page_is_rendered(): void
    {
        $this->get('/dev/403')
            ->assertStatus(403)
            ->assertSee('Akses ditolak');
    }

    public function test_not_found_page_is_rendered(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertStatus(404)
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_blade_layout_does_not_query_database(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/')->assertOk();

        $this->assertCount(0, DB::getQueryLog());

        DB::disableQueryLog();
    }

    public function test_navigation_definition_is_complete(): void
    {
        $this->assertCount(2, Navigation::for('pemesan'));
        $this->assertCount(4, Navigation::for('kasir'));
        $this->assertCount(1, Navigation::for('dapur'));
        $this->assertSame([], Navigation::for(null));
        $this->assertSame('Kasir', Navigation::label('kasir'));
        $this->assertSame('Tamu', Navigation::label(null));
    }
}
