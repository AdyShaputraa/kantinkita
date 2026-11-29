<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_google_user_is_created_as_pemesan(): void
    {
        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/katalog')
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'siti@example.com')->firstOrFail();

        $this->assertSame(UserRole::Pemesan, $user->role);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Siti Aminah', $user->nama_lengkap);
        $this->assertNull($user->password);
        $this->assertAuthenticatedAs($user);
    }

    public function test_repeated_google_login_does_not_create_duplicate(): void
    {
        $existing = User::factory()->pemesan()->withoutPassword()->create([
            'email' => 'siti@example.com',
            'google_id' => 'google-123',
        ]);

        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code')->assertRedirect('/katalog');

        $this->assertSame(1, User::where('google_id', 'google-123')->count());
        $this->assertAuthenticatedAs($existing);
    }

    public function test_existing_pemesan_email_is_linked_to_google_id(): void
    {
        $existing = User::factory()->pemesan()->create([
            'email' => 'siti@example.com',
        ]);

        $this->assertNull($existing->google_id);

        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code')->assertRedirect('/katalog');

        $this->assertSame('google-123', $existing->refresh()->google_id);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_kasir_account_is_rejected(): void
    {
        $kasir = User::factory()->kasir()->create([
            'email' => 'kasir@example.com',
        ]);

        $this->fakeGoogleUser(['email' => 'kasir@example.com', 'sub' => 'google-kasir']);

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($kasir->refresh()->google_id);
    }

    public function test_dapur_account_is_rejected(): void
    {
        User::factory()->dapur()->create([
            'email' => 'dapur@example.com',
        ]);

        $this->fakeGoogleUser(['email' => 'dapur@example.com', 'sub' => 'google-dapur']);

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_admin_account_is_rejected_by_google_login(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
        ]);

        $this->fakeGoogleUser(['email' => 'admin@example.com', 'sub' => 'google-admin']);

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_inactive_account_is_rejected_by_google_login(): void
    {
        User::factory()->pemesan()->withoutPassword()->nonaktif()->create([
            'email' => 'siti@example.com',
            'google_id' => 'google-123',
        ]);

        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_callback_without_code_is_rejected(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_callback_with_provider_error_is_rejected(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get('/auth/google/callback?error=access_denied')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_staff_rejection_uses_the_same_generic_message(): void
    {
        $message = 'Masuk dengan Google gagal. Silakan coba lagi atau masuk dengan username dan kata sandi.';

        User::factory()->kasir()->create(['email' => 'kasir@example.com']);

        $this->fakeGoogleUser(['email' => 'kasir@example.com', 'sub' => 'google-kasir']);

        $this->get('/auth/google/callback?code=test-code')
            ->assertSessionHasErrors(['google' => $message]);

        $this->fakeGoogleUser(['email' => 'tidak-ada@example.com', 'sub' => 'google-baru', 'email_verified' => false]);

        $this->get('/auth/google/callback?code=test-code')
            ->assertSessionHasErrors(['google' => $message]);
    }

    public function test_unverified_email_is_rejected(): void
    {
        $this->fakeGoogleUser(['email_verified' => false]);

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'siti@example.com']);
    }

    public function test_account_already_linked_to_another_google_id_is_rejected(): void
    {
        User::factory()->pemesan()->withoutPassword()->create([
            'email' => 'siti@example.com',
            'google_id' => 'google-lama',
        ]);

        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_username_is_generated_uniquely(): void
    {
        User::factory()->create(['username' => 'siti']);

        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code')->assertRedirect('/katalog');

        $this->assertDatabaseHas('users', [
            'email' => 'siti@example.com',
            'username' => 'siti-2',
        ]);
    }

    public function test_authenticated_user_cannot_start_google_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/auth/google/redirect')
            ->assertRedirect('/');
    }

    public function test_authenticated_user_cannot_hit_google_callback(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/auth/google/callback')
            ->assertRedirect('/');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_role_cannot_be_forced_through_google_callback(): void
    {
        $this->fakeGoogleUser();

        $this->get('/auth/google/callback?code=test-code&role=kasir')
            ->assertRedirect('/katalog');

        $this->assertSame(
            UserRole::Pemesan,
            User::where('email', 'siti@example.com')->firstOrFail()->role,
        );
    }

    public function test_login_and_register_pages_show_google_button(): void
    {
        $this->get('/login')->assertSee('Masuk dengan Google');
        $this->get('/register')->assertSee('Masuk dengan Google');
    }

    public function test_login_page_no_longer_shows_back_to_home_link(): void
    {
        $this->get('/login')->assertDontSee('Kembali ke beranda');
    }

    private function fakeGoogleUser(array $overrides = []): void
    {
        $data = array_merge([
            'sub' => 'google-123',
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'email_verified' => true,
        ], $overrides);

        $socialiteUser = (new SocialiteUser)->map([
            'id' => $data['sub'],
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        $socialiteUser->setRaw($data);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}
