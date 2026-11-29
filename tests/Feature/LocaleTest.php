<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_indonesian(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('Masuk ke Kantin Kita')
            ->assertSee('Ubah bahasa');
    }

    public function test_guest_can_switch_to_english(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Sign in to Kantin Kita')
            ->assertSee('Change language')
            ->assertSee('Sign in with Google');
    }

    public function test_authenticated_user_can_switch_locale(): void
    {
        $user = User::factory()->kasir()->create();

        $this->actingAs($user)
            ->post('/locale', ['locale' => 'en'])
            ->assertRedirect();

        $this->actingAs($user)
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('Menu & Stock')
            ->assertSee('Add Menu')
            ->assertSee('Search menu');
    }

    public function test_locale_persists_across_pages(): void
    {
        $user = User::factory()->kasir()->create();

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Cashier Dashboard')
            ->assertSee('Dashboard is not active yet');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->from('/login')
            ->post('/locale', ['locale' => 'fr'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('locale');

        $this->get('/login')
            ->assertSee('lang="id"', false);
    }

    public function test_validation_messages_follow_active_locale(): void
    {
        $this->withSession(['locale' => 'en'])
            ->from('/register')
            ->post('/register', [
                'nama_lengkap' => '',
                'username' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors([
                'nama_lengkap' => 'Full name is required.',
                'username' => 'Username is required.',
                'password' => 'Password is required.',
            ]);
    }

    public function test_locale_can_be_switched_back_to_indonesian(): void
    {
        $this->withSession(['locale' => 'en'])
            ->post('/locale', ['locale' => 'id'])
            ->assertRedirect();

        $this->get('/login')
            ->assertSee('lang="id"', false)
            ->assertSee('Masuk ke Kantin Kita');
    }

    public function test_locale_survives_logout(): void
    {
        $user = User::factory()->kasir()->create();

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->post('/logout')
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('lang="en"', false)
            ->assertSee('Sign in to Kantin Kita');
    }
}
