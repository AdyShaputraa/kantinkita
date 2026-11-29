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

    public function test_profile_update_does_not_change_email_or_password(): void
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
                'email' => 'baru@example.com',
                'password' => 'password-baru',
            ])
            ->assertRedirect('/profil');

        $user->refresh();

        $this->assertSame('ady@example.com', $user->email);
        $this->assertTrue(Hash::check('password-lama', $user->password));
    }

    public function test_profile_page_shows_linked_email_as_read_only(): void
    {
        $user = User::factory()->create(['email' => 'ady@example.com']);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('ady@example.com')
            ->assertSee('Email terhubung dengan akun Google dan tidak dapat diubah.');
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
