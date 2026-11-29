<?php

namespace Tests\Feature;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_table_shows_ten_rows_per_page(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach (range(1, 11) as $index) {
            MenuItem::factory()->create(['nama_menu' => sprintf('Menu Uji %02d', $index)]);
        }

        $this->actingAs($kasir)
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('Menu Uji 01')
            ->assertSee('Menu Uji 10')
            ->assertDontSee('Menu Uji 11')
            ->assertSee('Menampilkan 1-10 dari 11 menu')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Halaman 1')
            ->assertSee('Halaman 2')
            ->assertSee('page=2', false);

        $this->actingAs($kasir)
            ->get('/kasir/menus?page=2')
            ->assertOk()
            ->assertSee('Menu Uji 11')
            ->assertDontSee('Menu Uji 01')
            ->assertSee('Menampilkan 11-11 dari 11 menu')
            ->assertSee('rel="prev"', false)
            ->assertSee('Halaman 2');
    }

    public function test_pagination_controls_remain_visible_on_a_single_page(): void
    {
        MenuItem::factory()->create(['nama_menu' => 'Satu Menu']);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Sebelumnya')
            ->assertSee('Berikutnya')
            ->assertSee('Halaman 1')
            ->assertDontSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false);
    }

    public function test_pagination_links_preserve_menu_filters(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach (range(1, 11) as $index) {
            MenuItem::factory()->create([
                'nama_menu' => sprintf('Es Uji %02d', $index),
                'kategori' => MenuCategory::Minuman,
            ]);
        }

        $this->actingAs($kasir)
            ->get('/kasir/menus?kategori=minuman')
            ->assertOk()
            ->assertSee('Es Uji 01')
            ->assertSee('kategori=minuman', false)
            ->assertSee('page=2', false);

        $this->actingAs($kasir)
            ->get('/kasir/menus?kategori=minuman&page=2')
            ->assertOk()
            ->assertSee('Es Uji 11')
            ->assertDontSee('Es Uji 01');
    }

    public function test_admin_user_table_shows_ten_rows_per_page(): void
    {
        $admin = User::factory()->admin()->create([
            'nama_lengkap' => 'Admin Pagination',
            'username' => 'admin-pagination',
        ]);

        foreach (range(1, 11) as $index) {
            User::factory()->pemesan()->create([
                'nama_lengkap' => sprintf('Pengguna %02d', $index),
                'username' => sprintf('pengguna-%02d', $index),
            ]);
        }

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Pengguna 01')
            ->assertSee('Pengguna 09')
            ->assertDontSee('Pengguna 10')
            ->assertSee('Menampilkan 1-10 dari 12 akun')
            ->assertSee('page=2', false);

        $this->actingAs($admin)
            ->get('/admin/users?page=2')
            ->assertOk()
            ->assertSee('Pengguna 10')
            ->assertSee('Pengguna 11')
            ->assertDontSee('Pengguna 01')
            ->assertSee('Menampilkan 11-12 dari 12 akun')
            ->assertSee('rel="prev"', false);
    }

    public function test_pagination_follows_active_locale(): void
    {
        MenuItem::factory()->count(11)->create();

        $this->actingAs(User::factory()->kasir()->create())
            ->withSession(['locale' => 'en'])
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('Pagination navigation')
            ->assertSee('Previous')
            ->assertSee('Next')
            ->assertSee('Page 1')
            ->assertSee('Page 2');
    }
}
