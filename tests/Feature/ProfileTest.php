<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_profile(): void
    {
        $this->get('/profil')->assertRedirect('/login');
    }

    public function test_profile_page_shows_current_user_data(): void
    {
        $user = User::factory()->pemesan()->create([
            'nama_lengkap' => 'Ady Shaputra',
            'username' => 'adyshptr',
            'no_kontak' => '08123456789',
        ]);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Ady Shaputra')
            ->assertSee('adyshptr')
            ->assertSee('08123456789')
            ->assertSee('Informasi akun');
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->pemesan()->create(['username' => 'lama']);

        $this->actingAs($user)
            ->put('/profil', [
                'nama_lengkap' => '  Nama Baru  ',
                'username' => '  Ady_Baru ',
                'no_kontak' => '081200000000',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $user->refresh();

        $this->assertSame('Nama Baru', $user->nama_lengkap);
        $this->assertSame('ady_baru', $user->username);
        $this->assertSame('081200000000', $user->no_kontak);
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'sudahdipakai']);
        $user = User::factory()->create(['username' => 'milikku']);

        $this->actingAs($user)
            ->from('/profil')
            ->put('/profil', [
                'nama_lengkap' => $user->nama_lengkap,
                'username' => 'sudahdipakai',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors('username');
    }

    public function test_user_can_keep_own_username(): void
    {
        $user = User::factory()->create(['username' => 'tetap']);

        $this->actingAs($user)
            ->put('/profil', [
                'nama_lengkap' => $user->nama_lengkap,
                'username' => 'tetap',
                'no_kontak' => null,
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasNoErrors();
    }

    public function test_user_can_update_email_for_password_reset(): void
    {
        $user = User::factory()->pemesan()->create([
            'username' => 'ady_email',
            'email' => null,
        ]);

        $this->actingAs($user)
            ->put('/profil', [
                'nama_lengkap' => $user->nama_lengkap,
                'username' => 'ady_email',
                'email' => 'Baru@Example.com',
            ])
            ->assertRedirect('/profil');

        $this->assertSame('baru@example.com', $user->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);
        $user = User::factory()->create(['username' => 'milikku-email']);

        $this->actingAs($user)
            ->from('/profil')
            ->put('/profil', [
                'nama_lengkap' => $user->nama_lengkap,
                'username' => 'milikku-email',
                'email' => 'dipakai@example.com',
            ])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors('email');
    }

    public function test_profile_update_does_not_change_password(): void
    {
        $user = User::factory()->create([
            'username' => 'ady_lama',
            'email' => 'ady@example.com',
            'password' => 'password-lama',
        ]);

        $this->actingAs($user)
            ->put('/profil', [
                'nama_lengkap' => $user->nama_lengkap,
                'username' => $user->username,
                'password' => 'password-baru',
            ])
            ->assertRedirect('/profil');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_google_linked_email_cannot_be_changed(): void
    {
        $user = User::factory()->create([
            'username' => 'ady_google',
            'email' => 'ady@example.com',
            'google_id' => 'google-ady',
        ]);

        $this->actingAs($user)
            ->put('/profil', [
                'nama_lengkap' => $user->nama_lengkap,
                'username' => 'ady_google',
                'email' => 'baru@example.com',
            ])
            ->assertRedirect('/profil');

        $this->assertSame('ady@example.com', $user->fresh()->email);
    }

    public function test_profile_page_shows_linked_email_as_read_only(): void
    {
        $user = User::factory()->create([
            'email' => 'ady@example.com',
            'google_id' => 'google-ady',
        ]);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('ady@example.com')
            ->assertSee('Email terhubung dengan akun Google dan tidak dapat diubah.')
            ->assertDontSee('name="email"', false);
    }

    public function test_profile_page_shows_email_input_for_password_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('Dipakai untuk menerima tautan reset kata sandi.');
    }

    public function test_profile_validation_messages_follow_active_locale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->from('/profil')
            ->put('/profil', ['nama_lengkap' => '', 'username' => ''])
            ->assertRedirect('/profil')
            ->assertSessionHasErrors([
                'nama_lengkap' => 'Full name is required.',
                'username' => 'Username is required.',
            ]);
    }
}
