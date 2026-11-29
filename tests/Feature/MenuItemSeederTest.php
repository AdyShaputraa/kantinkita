<?php

namespace Tests\Feature;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Database\Seeders\MenuItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuItemSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_seeder_creates_demo_menus_across_categories(): void
    {
        $this->seed(MenuItemSeeder::class);

        $this->assertSame(50, MenuItem::count());
        $this->assertSame(20, MenuItem::where('kategori', MenuCategory::MakananUtama->value)->count());
        $this->assertSame(15, MenuItem::where('kategori', MenuCategory::Camilan->value)->count());
        $this->assertSame(15, MenuItem::where('kategori', MenuCategory::Minuman->value)->count());
        $this->assertSame(6, MenuItem::where('stok', 0)->count());
        $this->assertSame(4, MenuItem::where('aktif', false)->count());
    }

    public function test_menu_seeder_is_idempotent(): void
    {
        $this->seed(MenuItemSeeder::class);
        $this->seed(MenuItemSeeder::class);

        $this->assertSame(50, MenuItem::count());
        $this->assertSame(50, MenuItem::distinct()->count('nama_menu'));
    }

    public function test_seeded_menus_produce_correct_badges(): void
    {
        $this->seed(MenuItemSeeder::class);

        $available = MenuItem::where('nama_menu', 'Nasi Goreng Ayam')->firstOrFail();
        $soldOut = MenuItem::where('nama_menu', 'Ayam Geprek + Nasi')->firstOrFail();
        $inactive = MenuItem::where('nama_menu', 'Kopi Hitam')->firstOrFail();

        $this->assertSame('Tersedia', $available->status_ketersediaan);
        $this->assertSame('Habis', $soldOut->status_ketersediaan);

        $this->blade('<x-stock-badge :stock="$stock" :active="$active" />', [
            'stock' => $available->stok,
            'active' => $available->aktif,
        ])->assertSee('Tersedia');

        $this->blade('<x-stock-badge :stock="$stock" :active="$active" />', [
            'stock' => $soldOut->stok,
            'active' => $soldOut->aktif,
        ])->assertSee('Habis');

        $this->blade('<x-stock-badge :stock="$stock" :active="$active" />', [
            'stock' => $inactive->stok,
            'active' => $inactive->aktif,
        ])->assertSee('Nonaktif');
    }

    public function test_database_seeder_seeds_accounts_and_demo_menus(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(4, User::count());
        $this->assertSame(50, MenuItem::count());
        $this->assertDatabaseHas('users', ['username' => 'admin', 'role' => 'admin']);
        $this->assertDatabaseHas('menu_items', ['nama_menu' => 'Nasi Goreng Ayam', 'kategori' => 'makanan_utama']);
    }
}
