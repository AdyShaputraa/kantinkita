<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_user_routes(): void
    {
        $target = User::factory()->create();

        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/users/create')->assertRedirect('/login');
        $this->post('/admin/users', [])->assertRedirect('/login');
        $this->get("/admin/users/{$target->id}/edit")->assertRedirect('/login');
        $this->put("/admin/users/{$target->id}", [])->assertRedirect('/login');
        $this->patch("/admin/users/{$target->id}/password", [])->assertRedirect('/login');
    }

    public function test_non_admin_roles_are_forbidden_on_all_admin_user_routes(): void
    {
        $target = User::factory()->create();

        foreach ([
            User::factory()->pemesan()->create(),
            User::factory()->kasir()->create(),
            User::factory()->dapur()->create(),
        ] as $user) {
            $this->actingAs($user);

            $this->get('/admin/users')->assertForbidden();
            $this->get('/admin/users/create')->assertForbidden();
            $this->post('/admin/users', [])->assertForbidden();
            $this->get("/admin/users/{$target->id}/edit")->assertForbidden();
            $this->put("/admin/users/{$target->id}", [])->assertForbidden();
            $this->patch("/admin/users/{$target->id}/password", [])->assertForbidden();
        }
    }

    public function test_admin_sees_account_list(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Kelola Akun')
            ->assertSee($admin->username);
    }

    public function test_admin_can_filter_users_by_role_and_status(): void
    {
        $admin = $this->admin();
        User::factory()->kasir()->create(['username' => 'kasir-satu', 'nama_lengkap' => 'Kasir Satu']);
        User::factory()->pemesan()->create(['username' => 'pemesan-satu', 'nama_lengkap' => 'Pemesan Satu']);
        User::factory()->dapur()->nonaktif()->create(['username' => 'dapur-nonaktif', 'nama_lengkap' => 'Dapur Nonaktif']);

        $this->actingAs($admin)
            ->get('/admin/users?role=kasir')
            ->assertOk()
            ->assertSee('kasir-satu')
            ->assertDontSee('pemesan-satu');

        $this->actingAs($admin)
            ->get('/admin/users?status=nonaktif')
            ->assertOk()
            ->assertSee('dapur-nonaktif')
            ->assertDontSee('kasir-satu');
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/users', [
                'nama_lengkap' => '  Kasir Baru  ',
                'username' => '  Kasir_Baru ',
                'email' => 'Kasir@Example.com',
                'no_kontak' => '081200000002',
                'role' => 'kasir',
                'aktif' => '1',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'Akun berhasil dibuat.');

        $user = User::where('username', 'kasir_baru')->firstOrFail();

        $this->assertSame('Kasir Baru', $user->nama_lengkap);
        $this->assertSame('kasir@example.com', $user->email);
        $this->assertSame(UserRole::Kasir, $user->role);
        $this->assertTrue($user->aktif);
        $this->assertTrue(Hash::check('password-baru', $user->password));
    }

    public function test_admin_can_create_inactive_user(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/users', [
                'nama_lengkap' => 'Akun Nonaktif',
                'username' => 'akun-nonaktif',
                'role' => 'dapur',
                'aktif' => '0',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect('/admin/users');

        $this->assertFalse(User::where('username', 'akun-nonaktif')->firstOrFail()->aktif);
    }

    public function test_invalid_role_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->from('/admin/users/create')
            ->post('/admin/users', [
                'nama_lengkap' => 'Akun Salah',
                'username' => 'akun-salah',
                'role' => 'pemilik',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect('/admin/users/create')
            ->assertSessionHasErrors('role');
    }

    public function test_admin_can_update_user(): void
    {
        $target = User::factory()->pemesan()->create(['username' => 'target-lama']);

        $this->actingAs($this->admin())
            ->put("/admin/users/{$target->id}", [
                'nama_lengkap' => 'Target Baru',
                'username' => 'target-baru',
                'email' => 'target@example.com',
                'no_kontak' => '081200000003',
                'role' => 'kasir',
                'aktif' => '1',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'Akun berhasil diperbarui.');

        $target->refresh();

        $this->assertSame('Target Baru', $target->nama_lengkap);
        $this->assertSame('target-baru', $target->username);
        $this->assertSame('target@example.com', $target->email);
        $this->assertSame(UserRole::Kasir, $target->role);
        $this->assertTrue($target->aktif);
    }

    public function test_admin_can_deactivate_user(): void
    {
        $target = User::factory()->pemesan()->create(['username' => 'target-aktif']);

        $this->actingAs($this->admin())
            ->put("/admin/users/{$target->id}", [
                'nama_lengkap' => $target->nama_lengkap,
                'username' => 'target-aktif',
                'role' => 'pemesan',
                'aktif' => '0',
            ])
            ->assertRedirect('/admin/users');

        $this->assertFalse($target->fresh()->aktif);
    }

    public function test_duplicate_username_and_email_are_rejected(): void
    {
        User::factory()->create(['username' => 'sudah-dipakai', 'email' => 'dipakai@example.com']);
        $target = User::factory()->create(['username' => 'target-akun']);

        $this->actingAs($this->admin())
            ->from("/admin/users/{$target->id}/edit")
            ->put("/admin/users/{$target->id}", [
                'nama_lengkap' => $target->nama_lengkap,
                'username' => 'sudah-dipakai',
                'email' => 'dipakai@example.com',
                'role' => 'pemesan',
                'aktif' => '1',
            ])
            ->assertRedirect("/admin/users/{$target->id}/edit")
            ->assertSessionHasErrors(['username', 'email']);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from("/admin/users/{$admin->id}/edit")
            ->put("/admin/users/{$admin->id}", [
                'nama_lengkap' => $admin->nama_lengkap,
                'username' => $admin->username,
                'role' => 'pemesan',
                'aktif' => '1',
            ])
            ->assertRedirect("/admin/users/{$admin->id}/edit")
            ->assertSessionHasErrors(['role' => 'Admin terakhir tidak dapat diturunkan perannya atau dinonaktifkan.']);

        $this->assertTrue($admin->fresh()->hasRole(UserRole::Admin));
    }

    public function test_last_admin_cannot_be_deactivated(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from("/admin/users/{$admin->id}/edit")
            ->put("/admin/users/{$admin->id}", [
                'nama_lengkap' => $admin->nama_lengkap,
                'username' => $admin->username,
                'role' => 'admin',
                'aktif' => '0',
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->aktif);
    }

    public function test_admin_can_be_demoted_when_another_active_admin_exists(): void
    {
        $actingAdmin = $this->admin('admin-utama');
        $otherAdmin = $this->admin('admin-kedua');

        $this->actingAs($actingAdmin)
            ->put("/admin/users/{$otherAdmin->id}", [
                'nama_lengkap' => $otherAdmin->nama_lengkap,
                'username' => 'admin-kedua',
                'role' => 'pemesan',
                'aktif' => '1',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success', 'Akun berhasil diperbarui.');

        $this->assertTrue($otherAdmin->fresh()->hasRole(UserRole::Pemesan));
    }

    public function test_admin_can_reset_user_password(): void
    {
        $target = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($this->admin())
            ->patch("/admin/users/{$target->id}/password", [
                'password' => 'password-baru-61',
                'password_confirmation' => 'password-baru-61',
            ])
            ->assertRedirect("/admin/users/{$target->id}/edit")
            ->assertSessionHas('success', 'Kata sandi akun berhasil direset.');

        $this->assertTrue(Hash::check('password-baru-61', $target->fresh()->password));
    }

    public function test_reset_password_requires_confirmation(): void
    {
        $target = User::factory()->create(['password' => 'password-lama']);

        $this->actingAs($this->admin())
            ->from("/admin/users/{$target->id}/edit")
            ->patch("/admin/users/{$target->id}/password", [
                'password' => 'password-baru-61',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password-lama', $target->fresh()->password));
    }

    public function test_edit_page_does_not_expose_password_hash(): void
    {
        $target = User::factory()->create(['password' => 'rahasia123']);

        $this->actingAs($this->admin())
            ->get("/admin/users/{$target->id}/edit")
            ->assertOk()
            ->assertDontSee($target->password);
    }

    public function test_there_is_no_hard_delete_route_for_users(): void
    {
        $this->assertFalse(Route::has('admin.users.destroy'));
    }

    public function test_admin_dashboard_links_to_user_management(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee(route('admin.users.index'));
    }

    public function test_user_management_messages_follow_english_locale(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->post('/admin/users', [
                'nama_lengkap' => 'English User',
                'username' => 'english-user',
                'role' => 'pemesan',
                'aktif' => '1',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHas('success', 'User created successfully.');

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->from("/admin/users/{$admin->id}/edit")
            ->put("/admin/users/{$admin->id}", [
                'nama_lengkap' => $admin->nama_lengkap,
                'username' => $admin->username,
                'role' => 'pemesan',
                'aktif' => '1',
            ])
            ->assertSessionHasErrors(['role' => 'The last admin cannot be demoted or deactivated.']);
    }

    private function admin(string $username = 'admin-utama'): User
    {
        return User::factory()->admin()->create(['username' => $username]);
    }
}
