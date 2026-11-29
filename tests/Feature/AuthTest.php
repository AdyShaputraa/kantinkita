<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Kantin Kita');
    }

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_root_redirects_authenticated_user_to_role_home(): void
    {
        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/')
            ->assertRedirect('/katalog');

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/')
            ->assertRedirect('/kasir/dashboard');

        $this->actingAs(User::factory()->dapur()->create())
            ->get('/')
            ->assertRedirect('/dapur/queue');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/')
            ->assertRedirect('/admin/dashboard');
    }

    public function test_pemesan_is_redirected_to_catalog(): void
    {
        $user = User::factory()->pemesan()->create([
            'username' => 'pemesan-test',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'pemesan-test',
            'password' => 'password',
        ])->assertRedirect('/katalog');

        $this->assertAuthenticatedAs($user);
    }

    public function test_kasir_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->kasir()->create([
            'username' => 'kasir-test',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'kasir-test',
            'password' => 'password',
        ])->assertRedirect('/kasir/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_dapur_is_redirected_to_queue(): void
    {
        $user = User::factory()->dapur()->create([
            'username' => 'dapur-test',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'dapur-test',
            'password' => 'password',
        ])->assertRedirect('/dapur/queue');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $user = User::factory()->admin()->create([
            'username' => 'admin-test',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'admin-test',
            'password' => 'password',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_email(): void
    {
        $user = User::factory()->pemesan()->create([
            'username' => 'email-login',
            'email' => 'email-login@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'email-login@example.com',
            'password' => 'password',
        ])->assertRedirect('/katalog');

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_login_is_case_insensitive(): void
    {
        $user = User::factory()->pemesan()->create([
            'username' => 'email-case',
            'email' => 'email-case@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'EMAIL-CASE@EXAMPLE.COM',
            'password' => 'password',
        ])->assertRedirect('/katalog');

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->pemesan()->nonaktif()->create([
            'username' => 'nonaktif-test',
            'password' => 'password',
        ]);

        $this->from('/login')
            ->post('/login', [
                'username' => 'nonaktif-test',
                'password' => 'password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_user_session_is_terminated(): void
    {
        $user = User::factory()->pemesan()->nonaktif()->create();

        $this->actingAs($user)
            ->get('/katalog')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        $this->from('/login')
            ->post('/login', [
                'username' => 'tidak-ada',
                'password' => 'salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/katalog')->assertRedirect('/login');
        $this->get('/kasir/dashboard')->assertRedirect('/login');
        $this->get('/dapur/queue')->assertRedirect('/login');
    }

    public function test_login_returns_to_intended_url(): void
    {
        $this->get('/kasir/dashboard')->assertRedirect('/login');

        User::factory()->kasir()->create([
            'username' => 'kasir-intended',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'username' => 'kasir-intended',
            'password' => 'password',
        ])->assertRedirect('/kasir/dashboard');
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/');
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'username' => 'tidak-ada',
                'password' => 'salah',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'username' => 'tidak-ada',
            'password' => 'salah',
        ])->assertStatus(429);
    }
}
