<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_password_has_visibility_toggle(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'x-bind:type'));
        $this->assertStringContainsString('Tampilkan kata sandi', $html);
        $this->assertStringContainsString('Sembunyikan kata sandi', $html);
    }

    public function test_register_password_fields_have_visibility_toggles(): void
    {
        $html = $this->get('/register')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'x-bind:type'));
        $this->assertStringContainsString('Tampilkan kata sandi', $html);
    }

    public function test_reset_password_fields_have_visibility_toggles(): void
    {
        $user = User::factory()->create(['email' => 'ady@example.com']);
        $token = Password::createToken($user);

        $html = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count($html, 'x-bind:type'));
        $this->assertStringContainsString('Tampilkan kata sandi', $html);
    }

    public function test_settings_password_fields_have_visibility_toggles(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get('/pengaturan')
            ->assertOk()
            ->getContent();

        $this->assertSame(3, substr_count($html, 'x-bind:type'));
        $this->assertStringContainsString('Tampilkan kata sandi', $html);
    }
}
