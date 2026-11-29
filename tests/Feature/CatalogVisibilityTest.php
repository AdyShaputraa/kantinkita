<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use Database\Seeders\MenuItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_scope_hides_inactive_menu(): void
    {
        MenuItem::factory()->create(['nama_menu' => 'Menu Aktif', 'aktif' => true, 'stok' => 5]);
        MenuItem::factory()->nonaktif()->create(['nama_menu' => 'Menu Nonaktif', 'stok' => 10]);

        $names = MenuItem::tampilDiKatalog()->pluck('nama_menu');

        $this->assertTrue($names->contains('Menu Aktif'));
        $this->assertFalse($names->contains('Menu Nonaktif'));
        $this->assertSame(1, MenuItem::tampilDiKatalog()->count());
    }

    public function test_catalog_scope_keeps_out_of_stock_menu_visible(): void
    {
        MenuItem::factory()->habis()->create(['nama_menu' => 'Menu Habis']);

        $menu = MenuItem::tampilDiKatalog()->firstOrFail();

        $this->assertSame('Menu Habis', $menu->nama_menu);
        $this->assertSame('Habis', $menu->status_ketersediaan);
    }

    public function test_toggling_status_changes_catalog_visibility(): void
    {
        $menu = MenuItem::factory()->create(['aktif' => true]);

        $this->assertTrue(MenuItem::tampilDiKatalog()->whereKey($menu->id)->exists());

        $menu->update(['aktif' => false]);

        $this->assertFalse(MenuItem::tampilDiKatalog()->whereKey($menu->id)->exists());
    }

    public function test_seeded_demo_catalog_hides_the_inactive_menu(): void
    {
        $this->seed(MenuItemSeeder::class);

        $catalog = MenuItem::tampilDiKatalog()->pluck('nama_menu');

        $this->assertTrue($catalog->contains('Nasi Goreng Ayam'));
        $this->assertFalse($catalog->contains('Kopi Hitam'));
        $this->assertCount(11, $catalog);
    }
}
