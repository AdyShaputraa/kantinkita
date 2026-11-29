<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_menu_contains_profile_settings_and_logout_in_order(): void
    {
        $user = User::factory()->kasir()->create();

        $html = $this->actingAs($user)
            ->get('/kasir/dashboard')
            ->assertOk()
            ->getContent();

        $menu = strpos($html, 'id="account-menu"');
        $profile = strpos($html, route('profile.edit'));
        $settings = strpos($html, route('settings.edit'));
        $logout = strpos($html, 'action="'.route('logout').'"');

        $this->assertNotFalse($menu);
        $this->assertNotFalse($profile);
        $this->assertNotFalse($settings);
        $this->assertNotFalse($logout);

        $this->assertTrue($menu < $profile);
        $this->assertTrue($profile < $settings);
        $this->assertTrue($settings < $logout);
    }

    public function test_account_trigger_and_menu_expose_keyboard_semantics(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('aria-controls="account-menu"', false)
            ->assertSee('aria-labelledby="account-menu-trigger"', false)
            ->assertSee('role="menu"', false)
            ->assertSee('x-bind:aria-expanded="open"', false)
            ->assertSee('x-on:keydown.escape', false)
            ->assertSee('x-on:click.outside', false)
            ->assertSee('x-on:keydown.down.prevent="show()"', false)
            ->assertSee('x-on:keydown.down.prevent="move(1)"', false);
    }

    public function test_logout_is_a_post_form_inside_the_menu(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get('/katalog')
            ->assertOk()
            ->getContent();

        $menu = strpos($html, 'id="account-menu"');
        $logoutForm = strpos($html, '<form method="POST" action="'.route('logout').'"');

        $this->assertNotFalse($menu);
        $this->assertNotFalse($logoutForm);
        $this->assertTrue($menu < $logoutForm);
    }

    public function test_account_menu_labels_follow_active_locale(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['locale' => 'en'])
            ->get('/profil')
            ->assertOk()
            ->assertSee('Account information')
            ->assertSee('Profile')
            ->assertSee('Settings')
            ->assertSee('Log out');
    }
}
