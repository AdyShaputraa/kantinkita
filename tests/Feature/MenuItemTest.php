<?php

namespace Tests\Feature;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MenuItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_items_table_has_expected_columns_and_indexes(): void
    {
        foreach (['id', 'nama_menu', 'kategori', 'harga', 'stok', 'aktif', 'created_at', 'updated_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('menu_items', $column), "Kolom {$column} tidak ada.");
        }

        $this->assertFalse(Schema::hasColumn('menu_items', 'status_ketersediaan'));

        $indexes = collect(Schema::getIndexes('menu_items'))->pluck('name');

        $this->assertContains('menu_items_aktif_kategori_index', $indexes);
        $this->assertContains('menu_items_nama_menu_index', $indexes);
    }

    public function test_factory_creates_valid_menu_item(): void
    {
        $menu = MenuItem::factory()->create();

        $this->assertInstanceOf(MenuCategory::class, $menu->kategori);
        $this->assertGreaterThan(0, $menu->harga);
        $this->assertGreaterThan(0, $menu->stok);
        $this->assertTrue($menu->aktif);
        $this->assertTrue($menu->exists);
    }

    public function test_availability_is_tersedia_when_active_and_stocked(): void
    {
        $menu = MenuItem::factory()->create([
            'stok' => 5,
            'aktif' => true,
        ]);

        $this->assertSame('Tersedia', $menu->status_ketersediaan);
    }

    public function test_availability_is_habis_when_out_of_stock(): void
    {
        $menu = MenuItem::factory()->habis()->create();

        $this->assertSame('Habis', $menu->status_ketersediaan);
    }

    public function test_inactive_menu_remains_available_in_database(): void
    {
        $menu = MenuItem::factory()->nonaktif()->create();

        $this->assertFalse($menu->aktif);
        $this->assertNotNull(MenuItem::find($menu->id));
    }

    public function test_factory_states_produce_expected_values(): void
    {
        $this->assertSame(0, MenuItem::factory()->habis()->create()->stok);
        $this->assertFalse(MenuItem::factory()->nonaktif()->create()->aktif);
        $this->assertGreaterThan(0, MenuItem::factory()->tersedia()->create()->stok);
    }

    public function test_stock_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);

        MenuItem::factory()->create(['stok' => -1]);
    }

    public function test_price_is_cast_to_two_decimal_places(): void
    {
        $menu = MenuItem::factory()->create(['harga' => 15000]);

        $this->assertSame('15000.00', $menu->harga);
        $this->assertSame('15000.00', $menu->fresh()->harga);
    }
}
