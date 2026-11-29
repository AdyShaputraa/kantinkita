<?php

namespace Tests\Feature;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_menu_routes(): void
    {
        $menu = MenuItem::factory()->create();

        $this->get('/kasir/menus')->assertRedirect('/login');
        $this->get('/kasir/menus/create')->assertRedirect('/login');
        $this->get("/kasir/menus/{$menu->id}/edit")->assertRedirect('/login');
    }

    public function test_non_kasir_roles_cannot_access_menu_routes(): void
    {
        $menu = MenuItem::factory()->create();

        foreach ([User::factory()->pemesan()->create(), User::factory()->dapur()->create()] as $user) {
            $this->actingAs($user);

            $this->get('/kasir/menus')->assertForbidden();
            $this->get('/kasir/menus/create')->assertForbidden();
            $this->post('/kasir/menus', [])->assertForbidden();
            $this->get("/kasir/menus/{$menu->id}/edit")->assertForbidden();
            $this->put("/kasir/menus/{$menu->id}", [])->assertForbidden();
            $this->patch("/kasir/menus/{$menu->id}/status")->assertForbidden();
            $this->patch("/kasir/menus/{$menu->id}/stok", [])->assertForbidden();
        }
    }

    public function test_kasir_sees_menu_list_with_details(): void
    {
        MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng Spesial',
            'kategori' => MenuCategory::MakananUtama,
            'harga' => 18000,
            'stok' => 7,
            'aktif' => true,
        ]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('Nasi Goreng Spesial')
            ->assertSee('Makanan Utama')
            ->assertSee('Rp18.000')
            ->assertSee('name="stok"', false)
            ->assertSee('value="7"', false)
            ->assertSee('Tersedia');
    }

    public function test_kasir_can_create_menu(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->post('/kasir/menus', [
                'nama_menu' => 'Es Teh Manis',
                'kategori' => 'minuman',
                'harga' => '5000',
                'stok' => '12',
                'aktif' => '1',
            ])
            ->assertRedirect('/kasir/menus')
            ->assertSessionHas('success');

        $menu = MenuItem::where('nama_menu', 'Es Teh Manis')->firstOrFail();

        $this->assertSame(MenuCategory::Minuman, $menu->kategori);
        $this->assertSame('5000.00', $menu->harga);
        $this->assertSame(12, $menu->stok);
        $this->assertTrue($menu->aktif);
    }

    public function test_menu_can_be_created_as_inactive(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->post('/kasir/menus', [
                'nama_menu' => 'Menu Arsip',
                'kategori' => 'camilan',
                'harga' => '8000',
                'stok' => '0',
                'aktif' => '0',
            ])
            ->assertRedirect('/kasir/menus');

        $this->assertFalse(MenuItem::where('nama_menu', 'Menu Arsip')->firstOrFail()->aktif);
    }

    public function test_invalid_menu_data_is_rejected(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus/create')
            ->post('/kasir/menus', [
                'nama_menu' => '',
                'kategori' => 'tidak-valid',
                'harga' => '0',
                'stok' => '-1',
            ])
            ->assertRedirect('/kasir/menus/create')
            ->assertSessionHasErrors(['nama_menu', 'kategori', 'harga', 'stok']);

        $this->assertDatabaseCount('menu_items', 0);
    }

    public function test_kasir_can_update_menu(): void
    {
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Mie Ayam',
            'harga' => 12000,
            'stok' => 10,
        ]);

        $this->actingAs(User::factory()->kasir()->create())
            ->put(route('kasir.menus.update', $menu), [
                'nama_menu' => 'Mie Ayam Bakso',
                'kategori' => 'makanan_utama',
                'harga' => '15000',
                'stok' => '8',
                'aktif' => '1',
            ])
            ->assertRedirect('/kasir/menus')
            ->assertSessionHas('success');

        $menu->refresh();

        $this->assertSame('Mie Ayam Bakso', $menu->nama_menu);
        $this->assertSame('15000.00', $menu->harga);
        $this->assertSame(8, $menu->stok);
    }

    public function test_invalid_update_is_rejected(): void
    {
        $menu = MenuItem::factory()->create();

        $this->actingAs(User::factory()->kasir()->create())
            ->from(route('kasir.menus.edit', $menu))
            ->put(route('kasir.menus.update', $menu), [
                'nama_menu' => '',
                'kategori' => 'minuman',
                'harga' => '-100',
                'stok' => '0',
            ])
            ->assertRedirect(route('kasir.menus.edit', $menu))
            ->assertSessionHasErrors(['nama_menu', 'harga']);
    }

    public function test_menu_status_can_be_toggled(): void
    {
        $menu = MenuItem::factory()->create(['aktif' => true]);

        $this->actingAs(User::factory()->kasir()->create());

        $this->patch(route('kasir.menus.status', $menu))
            ->assertRedirect('/kasir/menus')
            ->assertSessionHas('success');

        $this->assertFalse($menu->refresh()->aktif);

        $this->patch(route('kasir.menus.status', $menu))
            ->assertRedirect('/kasir/menus');

        $this->assertTrue($menu->refresh()->aktif);
    }

    public function test_inactive_menu_remains_in_cashier_list(): void
    {
        MenuItem::factory()->nonaktif()->create(['nama_menu' => 'Menu Lama']);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('Menu Lama');
    }

    public function test_menu_list_can_be_filtered(): void
    {
        MenuItem::factory()->create([
            'nama_menu' => 'Kopi Hitam',
            'kategori' => MenuCategory::Minuman,
            'aktif' => true,
        ]);

        MenuItem::factory()->nonaktif()->create([
            'nama_menu' => 'Nasi Campur',
            'kategori' => MenuCategory::MakananUtama,
        ]);

        $this->actingAs(User::factory()->kasir()->create());

        $this->get('/kasir/menus?kategori=minuman')
            ->assertSee('Kopi Hitam')
            ->assertDontSee('Nasi Campur');

        $this->get('/kasir/menus?status=nonaktif')
            ->assertSee('Nasi Campur')
            ->assertDontSee('Kopi Hitam');

        $this->get('/kasir/menus?q=Kopi')
            ->assertSee('Kopi Hitam')
            ->assertDontSee('Nasi Campur');
    }

    public function test_create_and_edit_pages_are_available_for_kasir(): void
    {
        $menu = MenuItem::factory()->create(['nama_menu' => 'Sate Ayam']);

        $this->actingAs(User::factory()->kasir()->create());

        $this->get('/kasir/menus/create')
            ->assertOk()
            ->assertSee('Tambah Menu');

        $this->get(route('kasir.menus.edit', $menu))
            ->assertOk()
            ->assertSee('Ubah Menu')
            ->assertSee('Sate Ayam');
    }
}
