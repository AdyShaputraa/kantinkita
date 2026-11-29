<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_can_set_stock_to_zero_and_badge_becomes_habis(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus')
            ->patch(route('kasir.menus.stock', $menu), ['stok' => 0])
            ->assertRedirect('/kasir/menus')
            ->assertSessionHas('success');

        $this->assertSame(0, $menu->refresh()->stok);
        $this->assertSame('Habis', $menu->status_ketersediaan);
    }

    public function test_kasir_can_restock_menu(): void
    {
        $menu = MenuItem::factory()->habis()->create();

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus')
            ->patch(route('kasir.menus.stock', $menu), ['stok' => 12])
            ->assertRedirect('/kasir/menus');

        $this->assertSame(12, $menu->refresh()->stok);
        $this->assertSame('Tersedia', $menu->status_ketersediaan);
    }

    public function test_stock_must_be_zero_or_greater(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus')
            ->patch(route('kasir.menus.stock', $menu), ['stok' => -1])
            ->assertRedirect('/kasir/menus')
            ->assertSessionHasErrors('stok');

        $this->assertSame(5, $menu->refresh()->stok);
    }

    public function test_stock_must_be_an_integer(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus')
            ->patch(route('kasir.menus.stock', $menu), ['stok' => 'sepuluh'])
            ->assertRedirect('/kasir/menus')
            ->assertSessionHasErrors('stok');

        $this->assertSame(5, $menu->refresh()->stok);
    }

    public function test_stock_is_required(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus')
            ->patch(route('kasir.menus.stock', $menu), [])
            ->assertRedirect('/kasir/menus')
            ->assertSessionHasErrors('stok');

        $this->assertSame(5, $menu->refresh()->stok);
    }

    public function test_guest_and_non_kasir_cannot_update_stock(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->patch(route('kasir.menus.stock', $menu), ['stok' => 1])
            ->assertRedirect('/login');

        foreach ([User::factory()->pemesan()->create(), User::factory()->dapur()->create()] as $user) {
            $this->actingAs($user)
                ->patch(route('kasir.menus.stock', $menu), ['stok' => 1])
                ->assertForbidden();
        }

        $this->assertSame(5, $menu->refresh()->stok);
    }

    public function test_stock_update_keeps_filters_in_redirect(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/menus?status=aktif&kategori=makanan_utama')
            ->patch(route('kasir.menus.stock', $menu), ['stok' => 6])
            ->assertRedirect('/kasir/menus?status=aktif&kategori=makanan_utama');

        $this->assertSame(6, $menu->refresh()->stok);
    }

    public function test_stock_update_does_not_create_order_rows(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);
        $orderCount = Schema::hasTable('orders') ? DB::table('orders')->count() : 0;

        $this->actingAs(User::factory()->kasir()->create())
            ->patch(route('kasir.menus.stock', $menu), ['stok' => 8]);

        $after = Schema::hasTable('orders') ? DB::table('orders')->count() : 0;

        $this->assertSame($orderCount, $after);
        $this->assertSame(1, MenuItem::count());
    }

    public function test_index_shows_inline_stock_form_for_each_menu(): void
    {
        $menu = MenuItem::factory()->create(['nama_menu' => 'Es Jeruk', 'stok' => 4]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/menus')
            ->assertOk()
            ->assertSee('Es Jeruk')
            ->assertSee(route('kasir.menus.stock', $menu), false)
            ->assertSee('name="stok"', false);
    }
}
