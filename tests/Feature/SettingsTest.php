<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_settings(): void
    {
        $this->get('/pengaturan')->assertRedirect('/login');
        $this->put('/pengaturan/kata-sandi', [])->assertRedirect('/login');
    }

    public function test_settings_page_shows_change_password_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Ubah kata sandi')
            ->assertSee('Kata sandi saat ini')
            ->assertSee('Kata sandi baru')
            ->assertSee('Konfirmasi kata sandi baru');
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($user)
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'password-lama',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHas('success', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('sandi-baru-123', $user->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($user)
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'salah',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($user)
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'password-lama',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi baru tidak cocok.']);
    }

    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($user)
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'password-lama',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);
    }

    public function test_google_only_user_cannot_set_password_without_current_password(): void
    {
        $user = User::factory()->withoutPassword()->create([
            'email' => 'google@example.com',
            'google_id' => 'google-123',
        ]);

        $this->actingAs($user)
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Akun ini masuk melalui Google sehingga belum memiliki kata sandi.')
            ->assertDontSee('Kata sandi saat ini');

        $this->actingAs($user)
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'apa-saja',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHas('error', 'Akun ini masuk melalui Google sehingga belum memiliki kata sandi.');

        $this->assertNull($user->fresh()->password);
    }

    public function test_password_messages_follow_active_locale(): void
    {
        $user = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'salah',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertSessionHasErrors(['current_password' => 'Current password is incorrect.']);

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->from('/pengaturan')
            ->put('/pengaturan/kata-sandi', [
                'current_password' => 'password-lama',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertSessionHas('success', 'Password updated successfully.');
    }
}
