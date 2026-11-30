<?php

namespace Tests\Feature;

use App\Enums\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_lists_only_active_menu(): void
    {
        MenuItem::factory()->create(['nama_menu' => 'Nasi Aktif', 'aktif' => true]);
        MenuItem::factory()->nonaktif()->create(['nama_menu' => 'Menu Nonaktif']);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog')
            ->assertOk()
            ->assertSee('Nasi Aktif')
            ->assertDontSee('Menu Nonaktif');
    }

    public function test_out_of_stock_menu_has_disabled_add_button(): void
    {
        $habis = MenuItem::factory()->habis()->create(['nama_menu' => 'Menu Habis']);
        $tersedia = MenuItem::factory()->create(['nama_menu' => 'Menu Tersedia', 'stok' => 5]);

        $response = $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog')
            ->assertOk()
            ->assertSee('Menu Habis')
            ->assertSee('Menu Tersedia')
            ->assertSee('Habis')
            ->assertSee('Tersedia');

        $this->assertTrue($this->addButton($response->getContent(), $habis->id)->hasAttribute('disabled'));
        $this->assertFalse($this->addButton($response->getContent(), $tersedia->id)->hasAttribute('disabled'));
    }

    public function test_search_filters_menu_by_name(): void
    {
        MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng Spesial']);
        MenuItem::factory()->create(['nama_menu' => 'Es Teh Manis']);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?q=nasi')
            ->assertOk()
            ->assertSee('Nasi Goreng Spesial')
            ->assertDontSee('Es Teh Manis');
    }

    public function test_category_filter_limits_menu(): void
    {
        MenuItem::factory()->create([
            'nama_menu' => 'Nasi Putih',
            'kategori' => MenuCategory::MakananUtama,
        ]);
        MenuItem::factory()->create([
            'nama_menu' => 'Kopi Tubruk',
            'kategori' => MenuCategory::Minuman,
        ]);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?kategori=minuman')
            ->assertOk()
            ->assertSee('Kopi Tubruk')
            ->assertDontSee('Nasi Putih');
    }

    public function test_search_and_category_filter_can_be_combined(): void
    {
        MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'kategori' => MenuCategory::MakananUtama,
        ]);
        MenuItem::factory()->create([
            'nama_menu' => 'Nasi Uduk',
            'kategori' => MenuCategory::MakananUtama,
        ]);
        MenuItem::factory()->create([
            'nama_menu' => 'Es Teh',
            'kategori' => MenuCategory::Minuman,
        ]);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?q=nasi&kategori=makanan_utama')
            ->assertOk()
            ->assertSee('Nasi Goreng')
            ->assertSee('Nasi Uduk')
            ->assertDontSee('Es Teh');
    }

    public function test_filters_are_preserved_in_pagination_links(): void
    {
        foreach (range(1, 13) as $index) {
            MenuItem::factory()->create([
                'nama_menu' => sprintf('Es Uji %02d', $index),
                'kategori' => MenuCategory::Minuman,
                'stok' => 10,
            ]);
        }

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?q=Es&kategori=minuman')
            ->assertOk()
            ->assertSee('Es Uji 01')
            ->assertDontSee('Es Uji 13')
            ->assertSee('page=2', false)
            ->assertSee('kategori=minuman', false)
            ->assertSee('q=Es', false);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?q=Es&kategori=minuman&page=2')
            ->assertOk()
            ->assertSee('Es Uji 13')
            ->assertDontSee('Es Uji 01');
    }

    public function test_empty_state_appears_when_no_menu_matches(): void
    {
        MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng']);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?q=tidak-ada')
            ->assertOk()
            ->assertSee('Menu tidak ditemukan')
            ->assertSee('Ubah kata kunci atau kategori untuk menemukan menu lain.')
            ->assertSee('Reset');
    }

    public function test_invalid_category_filter_is_ignored(): void
    {
        MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng']);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog?kategori=tidak-ada')
            ->assertOk()
            ->assertSee('Nasi Goreng');
    }

    public function test_catalog_page_contains_cart_form(): void
    {
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 5,
        ]);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/katalog')
            ->assertOk()
            ->assertSee('Keranjang')
            ->assertSee('Keranjang masih kosong')
            ->assertSee('Pilih menu lalu tambahkan ke keranjang.')
            ->assertSee('x-data="cart(', false)
            ->assertSee('action="'.route('orders.store').'"', false)
            ->assertSee('name="catatan_pesanan"', false)
            ->assertSee('name="metode_bayar"', false)
            ->assertSee('value="midtrans"', false)
            ->assertDontSee('value="qris"', false)
            ->assertDontSee('value="transfer"', false)
            ->assertSee('data-menu-id="'.$menu->id.'"', false)
            ->assertSee('data-menu-price="15000"', false)
            ->assertSee('data-menu-stock="5"', false)
            ->assertSee('items.length === 0', false)
            ->assertSee('item.price * item.qty', false);
    }

    private function addButton(string $html, int $menuId): \DOMElement
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);

        $button = (new \DOMXPath($document))
            ->query(sprintf('//button[@data-menu-id="%d"]', $menuId))
            ->item(0);

        $this->assertInstanceOf(\DOMElement::class, $button);

        return $button;
    }
}
