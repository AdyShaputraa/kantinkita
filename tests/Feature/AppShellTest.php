<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_orders_theme_language_divider_and_account(): void
    {
        $user = User::factory()->kasir()->create(['nama_lengkap' => 'Ady Shaputra']);

        $html = $this->actingAs($user)
            ->get('/kasir/dashboard')
            ->assertOk()
            ->getContent();

        $theme = strpos($html, __('Ubah tema'));
        $language = strpos($html, __('Ubah bahasa'));
        $divider = strpos($html, 'bg-ink-900/15');
        $account = strpos($html, 'Ady Shaputra');

        $this->assertNotFalse($theme);
        $this->assertNotFalse($language);
        $this->assertNotFalse($divider);
        $this->assertNotFalse($account);

        $this->assertTrue($theme < $language, 'Theme switcher must come before the language switcher.');
        $this->assertTrue($language < $divider, 'The divider must follow the language switcher.');
        $this->assertTrue($divider < $account, 'Account information must come after the divider.');
    }

    public function test_sidebar_collapse_state_is_restored_from_local_storage(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee("localStorage.getItem('sidebar-collapsed')", false)
            ->assertSee("localStorage.setItem('sidebar-collapsed'", false)
            ->assertSee('Ciutkan navigasi')
            ->assertSee('Bentangkan navigasi');
    }

    public function test_sidebar_items_keep_accessible_labels_and_tooltips_when_collapsed(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Dashboard"', false)
            ->assertSee('title="Dashboard"', false)
            ->assertSee('title="Menu &amp; Stok"', false);
    }

    public function test_hamburger_controls_drawer_on_mobile_and_sidebar_on_desktop(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Buka navigasi"', false)
            ->assertSee('aria-controls="app-sidebar"', false)
            ->assertSee('id="app-sidebar"', false);
    }

    public function test_authenticated_shell_includes_footer(): void
    {
        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog')
            ->assertOk()
            ->assertSee('Teknik Informatika')
            ->assertSee('Universitas Adhiraja Reswara Sanjaya');
    }

    public function test_guest_card_shows_theme_and_language_controls_above_the_heading(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeInOrder([
                __('Kantin Kampus'),
                __('Ubah tema'),
                __('Ubah bahasa'),
                __('Masuk ke Kantin Kita'),
            ]);

        $this->get('/register')
            ->assertOk()
            ->assertSeeInOrder([
                __('Kantin Kampus'),
                __('Ubah tema'),
                __('Ubah bahasa'),
                __('Daftar Akun Pemesan'),
            ]);
    }
}
