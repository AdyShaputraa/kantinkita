<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_price_must_be_greater_than_zero(): void
    {
        $this->actingAs(User::factory()->kasir()->create());

        foreach (['0', '-1000'] as $price) {
            $this->from('/kasir/menus/create')
                ->post('/kasir/menus', $this->payload(['harga' => $price]))
                ->assertRedirect('/kasir/menus/create')
                ->assertSessionHasErrors(['harga' => 'Harga harus lebih dari 0.']);
        }

        $this->assertDatabaseCount('menu_items', 0);
    }

    public function test_price_must_be_numeric(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['harga' => 'mahal']))
            ->assertSessionHasErrors(['harga' => 'Harga harus berupa angka.']);
    }

    public function test_price_has_an_upper_bound(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['harga' => '100000000']))
            ->assertSessionHasErrors(['harga' => 'Harga terlalu besar.']);
    }

    public function test_price_and_stock_are_required(): void
    {
        $payload = $this->payload();
        unset($payload['harga'], $payload['stok']);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus/create')
            ->post('/kasir/menus', $payload)
            ->assertSessionHasErrors([
                'harga' => 'Harga wajib diisi.',
                'stok' => 'Stok wajib diisi.',
            ]);
    }

    public function test_stock_must_be_a_non_negative_integer(): void
    {
        $this->actingAs(User::factory()->kasir()->create());

        $this->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['stok' => '-1']))
            ->assertSessionHasErrors(['stok' => 'Stok tidak boleh negatif.']);

        $this->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['stok' => '1.5']))
            ->assertSessionHasErrors(['stok' => 'Stok harus berupa bilangan bulat.']);
    }

    public function test_name_is_required_and_limited_to_one_hundred_characters(): void
    {
        $this->actingAs(User::factory()->kasir()->create());

        $this->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['nama_menu' => '']))
            ->assertSessionHasErrors(['nama_menu' => 'Nama menu wajib diisi.']);

        $this->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['nama_menu' => str_repeat('a', 101)]))
            ->assertSessionHasErrors(['nama_menu' => 'Nama menu maksimal 100 karakter.']);
    }

    public function test_category_must_be_valid(): void
    {
        $this->actingAs(User::factory()->kasir()->create());

        $this->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['kategori' => '']))
            ->assertSessionHasErrors(['kategori' => 'Kategori wajib dipilih.']);

        $this->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['kategori' => 'pemilik']))
            ->assertSessionHasErrors(['kategori' => 'Kategori tidak valid.']);
    }

    public function test_active_flag_must_be_boolean(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus/create')
            ->post('/kasir/menus', $this->payload(['aktif' => 'mungkin']))
            ->assertSessionHasErrors(['aktif' => 'Status aktif tidak valid.']);
    }

    public function test_invalid_update_keeps_existing_menu_values(): void
    {
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Menu Asli',
            'harga' => 10000,
            'stok' => 5,
        ]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from(route('kasir.menus.edit', $menu))
            ->put(route('kasir.menus.update', $menu), [
                'nama_menu' => '',
                'kategori' => 'minuman',
                'harga' => '0',
                'stok' => '-2',
            ])
            ->assertRedirect(route('kasir.menus.edit', $menu))
            ->assertSessionHasErrors(['nama_menu', 'harga', 'stok']);

        $menu->refresh();

        $this->assertSame('Menu Asli', $menu->nama_menu);
        $this->assertSame('10000.00', $menu->harga);
        $this->assertSame(5, $menu->stok);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama_menu' => 'Nasi Goreng',
            'kategori' => 'makanan_utama',
            'harga' => '18000',
            'stok' => '10',
            'aktif' => '1',
        ], $overrides);
    }
}
