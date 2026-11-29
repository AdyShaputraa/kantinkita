<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_theme_switcher_is_available_on_authenticated_pages(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Ubah tema')
            ->assertSee('Terang')
            ->assertSee('Gelap')
            ->assertSee('Ikuti sistem');
    }

    public function test_theme_switcher_is_available_on_guest_auth_pages(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Ubah tema')
            ->assertSee('Ikuti sistem');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Ubah tema')
            ->assertSee('Ikuti sistem');
    }

    public function test_theme_is_applied_before_styles_on_every_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('prefers-color-scheme')
            ->assertSee("localStorage.getItem('theme')", false);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog')
            ->assertOk()
            ->assertSee('prefers-color-scheme')
            ->assertSee("localStorage.getItem('theme')", false);

        $this->get('/dev/403')
            ->assertStatus(403)
            ->assertSee('prefers-color-scheme')
            ->assertSee("localStorage.getItem('theme')", false);
    }
}
