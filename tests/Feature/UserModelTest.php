<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_expected_columns(): void
    {
        foreach (['id', 'nama_lengkap', 'username', 'email', 'google_id', 'password', 'role', 'aktif', 'no_kontak', 'remember_token', 'created_at', 'updated_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column), "Kolom {$column} tidak ada.");
        }

        $this->assertFalse(Schema::hasColumn('users', 'name'));
    }

    public function test_email_and_google_id_are_unique(): void
    {
        User::factory()->create(['email' => 'siti@example.com', 'google_id' => 'google-123']);

        $this->expectException(QueryException::class);

        User::factory()->create(['email' => 'siti@example.com']);
    }

    public function test_factory_defaults_to_pemesan_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::Pemesan, $user->role);
        $this->assertSame('pemesan', $user->roleValue());
        $this->assertTrue($user->hasRole('pemesan'));
        $this->assertTrue($user->hasRole(UserRole::Pemesan));
        $this->assertFalse($user->hasRole('kasir'));
    }

    public function test_factory_states_produce_expected_roles(): void
    {
        $this->assertSame(UserRole::Kasir, User::factory()->kasir()->create()->role);
        $this->assertSame(UserRole::Dapur, User::factory()->dapur()->create()->role);
        $this->assertSame(UserRole::Pemesan, User::factory()->pemesan()->create()->role);
        $this->assertSame(UserRole::Admin, User::factory()->admin()->create()->role);
    }

    public function test_users_are_active_by_default_and_can_be_deactivated(): void
    {
        $this->assertTrue(User::factory()->create()->aktif);
        $this->assertFalse(User::factory()->nonaktif()->create()->aktif);
    }

    public function test_password_is_hashed(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_password_can_be_null_for_google_only_accounts(): void
    {
        $user = User::factory()->withoutPassword()->create();

        $this->assertNull($user->password);
    }

    public function test_username_must_be_unique(): void
    {
        $existing = User::factory()->create(['username' => 'kasir-utama']);

        $this->expectException(QueryException::class);

        User::factory()->create(['username' => $existing->username]);
    }

    public function test_factory_generates_unique_usernames(): void
    {
        $users = User::factory()->count(10)->create();

        $this->assertCount(10, $users->unique('username'));
    }
}
