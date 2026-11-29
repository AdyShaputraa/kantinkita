<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_is_accessible_for_guests(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Daftar Akun Pemesan');
    }

    public function test_guest_can_register_as_pemesan(): void
    {
        $response = $this->post('/register', [
            'nama_lengkap' => 'Siti Aminah',
            'username' => 'siti',
            'no_kontak' => '08123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kasir',
        ]);

        $response->assertRedirect('/katalog');

        $user = User::where('username', 'siti')->firstOrFail();

        $this->assertSame(UserRole::Pemesan, $user->role);
        $this->assertSame('Siti Aminah', $user->nama_lengkap);
        $this->assertSame('08123456789', $user->no_kontak);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_username_is_normalized_to_lowercase(): void
    {
        $this->post('/register', [
            'nama_lengkap' => 'Naufal',
            'username' => 'NauFal',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/katalog');

        $this->assertDatabaseHas('users', ['username' => 'naufal']);
    }

    public function test_role_from_request_is_ignored(): void
    {
        $this->post('/register', [
            'nama_lengkap' => 'Penyusup',
            'username' => 'penyusup',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'dapur',
        ]);

        $this->assertSame(UserRole::Pemesan, User::where('username', 'penyusup')->firstOrFail()->role);
    }

    public function test_duplicate_username_is_rejected(): void
    {
        User::factory()->create(['username' => 'naufal']);

        $this->from('/register')
            ->post('/register', [
                'nama_lengkap' => 'Naufal Lain',
                'username' => 'naufal',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->from('/register')
            ->post('/register', [
                'nama_lengkap' => 'Siti Aminah',
                'username' => 'siti',
                'password' => 'password123',
                'password_confirmation' => 'berbeda123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $this->from('/register')
            ->post('/register', [
                'nama_lengkap' => 'Siti Aminah',
                'username' => 'siti',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_authenticated_user_cannot_open_register_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/register')
            ->assertRedirect('/');
    }
}
