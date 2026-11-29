<?php

namespace Tests\Feature;

use App\Support\Navigation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LayoutTest extends TestCase
{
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

    public function test_login_layout_does_not_query_database(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/login')->assertOk();

        $this->assertCount(0, DB::getQueryLog());

        DB::disableQueryLog();
    }

    public function test_navigation_definition_is_complete(): void
    {
        $this->assertCount(2, Navigation::for('pemesan'));
        $this->assertCount(4, Navigation::for('kasir'));
        $this->assertCount(1, Navigation::for('dapur'));
        $this->assertCount(2, Navigation::for('admin'));
        $this->assertSame([], Navigation::for(null));
        $this->assertSame('Kasir', Navigation::label('kasir'));
        $this->assertSame('Admin', Navigation::label('admin'));
        $this->assertSame('Tamu', Navigation::label(null));
    }
}
