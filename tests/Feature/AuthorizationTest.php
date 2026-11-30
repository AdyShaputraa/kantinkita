<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemesan_cannot_access_cashier_or_kitchen_routes(): void
    {
        $this->actingAs(User::factory()->pemesan()->create());

        foreach (['/kasir/dashboard', '/kasir/menus', '/kasir/orders', '/kasir/reports', '/dapur/queue'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_dapur_cannot_access_cashier_routes(): void
    {
        $this->actingAs(User::factory()->dapur()->create());

        foreach (['/kasir/dashboard', '/kasir/menus', '/kasir/orders', '/kasir/reports'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_kasir_cannot_access_customer_and_kitchen_routes(): void
    {
        $this->actingAs(User::factory()->kasir()->create());

        $this->get('/pesanan-saya')->assertForbidden();
        $this->get('/dapur/queue')->assertForbidden();
    }

    public function test_each_role_can_access_its_own_routes(): void
    {
        $this->actingAs(User::factory()->pemesan()->create());
        $this->get('/katalog')->assertOk();
        $this->get('/pesanan-saya')->assertOk();

        $this->actingAs(User::factory()->kasir()->create());
        $this->get('/kasir/dashboard')->assertOk();
        $this->get('/kasir/menus')->assertOk();
        $this->get('/kasir/orders')->assertOk();
        $this->get('/kasir/reports')->assertOk();

        $this->actingAs(User::factory()->dapur()->create());
        $this->get('/dapur/queue')->assertOk();
    }

    public function test_admin_can_access_admin_and_operational_routes(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            '/admin/dashboard',
            '/katalog',
            '/pesanan-saya',
            '/kasir/dashboard',
            '/kasir/menus',
            '/kasir/orders',
            '/kasir/reports',
            '/dapur/queue',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_non_admin_roles_cannot_access_admin_routes(): void
    {
        foreach ([
            User::factory()->pemesan()->create(),
            User::factory()->kasir()->create(),
            User::factory()->dapur()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get('/admin/dashboard')
                ->assertForbidden();
        }
    }

    public function test_sidebar_does_not_show_active_role_label(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertDontSee('Peran aktif');
    }

    public function test_forbidden_response_uses_friendly_page(): void
    {
        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/kasir/dashboard')
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_kasir_and_kitchen_routes_have_role_middleware(): void
    {
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! str_starts_with($uri, 'kasir/') && ! str_starts_with($uri, 'dapur/') && ! str_starts_with($uri, 'admin/')) {
                continue;
            }

            $middleware = $route->gatherMiddleware();

            $this->assertContains('auth', $middleware, "Route {$uri} tidak memakai auth.");
            $this->assertTrue(
                collect($middleware)->contains(fn (string $name) => str_starts_with($name, 'role:')),
                "Route {$uri} tidak memakai middleware role."
            );

            $checked++;
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_named_routes_use_expected_role(): void
    {
        $expectations = [
            'kasir.dashboard' => 'role:kasir',
            'kasir.menus.index' => 'role:kasir',
            'kasir.menus.create' => 'role:kasir',
            'kasir.menus.store' => 'role:kasir',
            'kasir.menus.edit' => 'role:kasir',
            'kasir.menus.update' => 'role:kasir',
            'kasir.menus.status' => 'role:kasir',
            'kasir.menus.stock' => 'role:kasir',
            'kasir.orders.index' => 'role:kasir',
            'kasir.orders.process' => 'role:kasir',
            'kasir.orders.ready' => 'role:kasir',
            'kasir.orders.complete' => 'role:kasir',
            'kasir.orders.cancel' => 'role:kasir',
            'kasir.payments.verify' => 'role:kasir',
            'kasir.reports.index' => 'role:kasir',
            'dapur.queue' => 'role:dapur',
            'dapur.orders.ready' => 'role:dapur',
            'admin.dashboard' => 'role:admin',
            'admin.users.index' => 'role:admin',
            'admin.users.create' => 'role:admin',
            'admin.users.store' => 'role:admin',
            'admin.users.edit' => 'role:admin',
            'admin.users.update' => 'role:admin',
            'admin.users.password' => 'role:admin',
            'orders.index' => 'role:pemesan',
        ];

        foreach ($expectations as $name => $role) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $this->assertContains($role, $route->gatherMiddleware(), "Route {$name} tidak memakai {$role}.");
        }
    }
}
