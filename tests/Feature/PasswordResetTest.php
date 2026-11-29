<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee(route('password.request'), false);
    }

    public function test_guest_can_open_forgot_password_page(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee('Kirim tautan reset');
    }

    public function test_reset_link_is_sent_to_existing_email(): void
    {
        Notification::fake();

        $user = User::factory()->pemesan()->create(['email' => 'ady@example.com']);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'ady@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', 'Tautan reset kata sandi telah dikirim ke email Anda.');

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use ($user) {
                $mail = $notification->toMail($user);

                return $mail->actionUrl === route('password.reset', [
                    'token' => $notification->token,
                    'email' => $user->email,
                ]);
            },
        );
    }

    public function test_unknown_email_is_rejected_without_sending_notification(): void
    {
        Notification::fake();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors(['email' => 'Pengguna dengan email tersebut tidak ditemukan.']);

        Notification::assertNothingSent();
    }

    public function test_email_is_required_and_must_be_valid(): void
    {
        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => ''])
            ->assertSessionHasErrors(['email' => 'Email wajib diisi.']);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'bukan-email'])
            ->assertSessionHasErrors(['email' => 'Email tidak valid.']);
    }

    public function test_reset_page_is_available_with_token_and_email(): void
    {
        $user = User::factory()->pemesan()->create(['email' => 'ady@example.com']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi')
            ->assertSee('ady@example.com')
            ->assertSee('name="token"', false);
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = User::factory()->pemesan()->create([
            'username' => 'ady-reset',
            'email' => 'ady@example.com',
            'password' => 'password-lama',
        ]);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'ady@example.com',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'Kata sandi berhasil direset.');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));

        $this->post('/login', [
            'username' => 'ady-reset',
            'password' => 'password-baru-123',
        ])->assertRedirect('/katalog');

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_invalid_token_is_rejected_and_password_is_unchanged(): void
    {
        $user = User::factory()->pemesan()->create([
            'email' => 'ady@example.com',
            'password' => 'password-lama',
        ]);

        $this->from(route('password.reset', ['token' => 'token-salah', 'email' => $user->email]))
            ->post('/reset-password', [
                'token' => 'token-salah',
                'email' => 'ady@example.com',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertSessionHasErrors(['email' => 'Token reset kata sandi tidak valid.']);

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = User::factory()->pemesan()->create(['email' => 'ady@example.com']);
        $token = Password::createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post('/reset-password', [
                'token' => $token,
                'email' => 'ady@example.com',
                'password' => 'password-baru-123',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi baru tidak cocok.']);
    }

    public function test_password_reset_messages_follow_active_locale(): void
    {
        $this->withSession(['locale' => 'en'])
            ->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertSessionHasErrors(['email' => "We can't find a user with that email address."]);
    }
}
