<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\HomePath;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_role_is_stored_and_recognized(): void
    {
        $user = User::factory()->admin()->create();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame('admin', $user->roleValue());
        $this->assertTrue($user->hasRole(UserRole::Admin));
        $this->assertTrue($user->hasRole('admin'));
        $this->assertFalse($user->hasRole(UserRole::Kasir));
    }

    public function test_admin_home_path_points_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertSame(route('admin.dashboard'), HomePath::for($admin));
    }

    public function test_admin_dashboard_lists_operational_areas(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Area kasir')
            ->assertSee('Area dapur')
            ->assertSee('Area pemesan');
    }

    public function test_admin_dashboard_follows_active_locale(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['locale' => 'en'])
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Admin Dashboard')
            ->assertSee('Cashier area');
    }

    public function test_seeder_creates_admin_demo_account(): void
    {
        $this->seed();

        $admin = User::where('username', 'admin')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole(UserRole::Admin));
        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_admin_navigation_contains_admin_dashboard(): void
    {
        $items = Navigation::for('admin');

        $this->assertCount(2, $items);
        $this->assertSame(__('Dashboard Admin'), $items[0]['label']);
        $this->assertSame('/admin/dashboard', $items[0]['path']);
        $this->assertSame(__('Kelola Akun'), $items[1]['label']);
        $this->assertSame('/admin/users', $items[1]['path']);
    }
}
