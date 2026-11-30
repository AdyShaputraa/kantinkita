<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_order_is_created_with_payment_log_and_stock_change(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 12,
        ]);

        $response = $this->actingAs($user)->post('/pesanan', $this->payload([
            ['menu_id' => $menu->id, 'jumlah' => 2],
        ], ['catatan_pesanan' => 'Tanpa sambal']));

        $order = Order::query()->firstOrFail();

        $response
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame($user->id, $order->user_id);
        $this->assertNull($order->kasir_id);
        $this->assertSame('Siti Aminah', $order->nama_pemesan);
        $this->assertSame(OrderType::Online, $order->tipe_pesanan);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->status_pesanan);
        $this->assertSame('30000.00', $order->total_harga);
        $this->assertSame('Tanpa sambal', $order->catatan_pesanan);
        $this->assertMatchesRegularExpression('/^KNT-\d{8}-\d{3,4}$/', $order->kode_pesanan);

        $item = $order->items()->firstOrFail();

        $this->assertSame($menu->id, $item->menu_id);
        $this->assertSame(2, $item->jumlah);
        $this->assertSame('15000.00', $item->harga_satuan);
        $this->assertSame('30000.00', $item->subtotal);

        $payment = $order->payment()->firstOrFail();

        $this->assertSame(PaymentMethod::Tunai, $payment->metode_bayar);
        $this->assertSame(PaymentStatus::Menunggu, $payment->status_bayar);
        $this->assertNull($payment->waktu_bayar);

        $log = $order->statusLogs()->firstOrFail();

        $this->assertNull($log->status_lama);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $log->status_baru);
        $this->assertSame($user->id, $log->user_id);
        $this->assertNotNull($log->created_at);

        $this->assertSame(10, $menu->fresh()->stok);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(1, $order->payment()->count());
        $this->assertSame(1, $order->statusLogs()->count());
    }

    public function test_order_total_sums_multiple_items(): void
    {
        $user = $this->pemesan();
        $nasi = MenuItem::factory()->create(['nama_menu' => 'Nasi', 'harga' => 10000, 'stok' => 5]);
        $es = MenuItem::factory()->create(['nama_menu' => 'Es Teh', 'harga' => 5000, 'stok' => 3]);

        $response = $this->actingAs($user)->post('/pesanan', $this->payload([
            ['menu_id' => $nasi->id, 'jumlah' => 2],
            ['menu_id' => $es->id, 'jumlah' => 1],
        ]));

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));

        $items = $order->items->keyBy('menu_id');

        $this->assertSame('25000.00', $order->total_harga);
        $this->assertSame('20000.00', $items[$nasi->id]->subtotal);
        $this->assertSame('5000.00', $items[$es->id]->subtotal);
        $this->assertSame(3, $nasi->fresh()->stok);
        $this->assertSame(2, $es->fresh()->stok);
        $this->assertSame(1, $order->payment()->count());
        $this->assertSame(1, $order->statusLogs()->count());
    }

    public function test_insufficient_stock_rejects_order_and_keeps_stock(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng', 'stok' => 1]);

        $response = $this->actingAs($user)
            ->from('/katalog')
            ->followingRedirects()
            ->post('/pesanan', $this->payload([
                ['menu_id' => $menu->id, 'jumlah' => 2],
            ]));

        $response
            ->assertOk()
            ->assertSee('sisa 1');

        $this->assertSame(1, $menu->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, OrderItem::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, OrderStatusLog::query()->count());
    }

    public function test_empty_cart_is_rejected(): void
    {
        $user = $this->pemesan();

        $response = $this->actingAs($user)
            ->from('/katalog')
            ->followingRedirects()
            ->post('/pesanan', $this->payload([]));

        $response
            ->assertOk()
            ->assertSee('Pilih minimal satu menu.');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_out_of_stock_menu_is_rejected(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->habis()->create(['nama_menu' => 'Menu Habis']);

        $this->actingAs($user)
            ->from('/katalog')
            ->post('/pesanan', $this->payload([
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ]))
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors('items');

        $this->assertSame(0, $menu->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_price_snapshot_survives_menu_price_change(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create(['harga' => 10000, 'stok' => 5]);

        $response = $this->actingAs($user)->post('/pesanan', $this->payload([
            ['menu_id' => $menu->id, 'jumlah' => 2],
        ]));

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));

        $menu->update(['harga' => 15000]);

        $this->assertSame('15000.00', $menu->fresh()->harga);
        $this->assertSame('20000.00', $order->fresh()->total_harga);
        $this->assertSame('10000.00', $order->items()->firstOrFail()->harga_satuan);
        $this->assertSame('20000.00', $order->items()->firstOrFail()->subtotal);
    }

    public function test_failed_item_rolls_back_all_changes(): void
    {
        $user = $this->pemesan();
        $available = MenuItem::factory()->create(['nama_menu' => 'Nasi', 'stok' => 5]);
        $insufficient = MenuItem::factory()->create(['nama_menu' => 'Es Teh', 'stok' => 1]);

        $response = $this->actingAs($user)
            ->from('/katalog')
            ->post('/pesanan', $this->payload([
                ['menu_id' => $available->id, 'jumlah' => 2],
                ['menu_id' => $insufficient->id, 'jumlah' => 2],
            ]));

        $response
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors('items');

        $this->assertSame(5, $available->fresh()->stok);
        $this->assertSame(1, $insufficient->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, OrderItem::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, OrderStatusLog::query()->count());
    }

    public function test_inactive_menu_is_rejected(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->nonaktif()->create(['nama_menu' => 'Menu Lama', 'stok' => 10]);

        $this->actingAs($user)
            ->from('/katalog')
            ->post('/pesanan', $this->payload([
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ]))
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors('items');

        $this->assertSame(10, $menu->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_duplicate_menu_items_are_rejected(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs($user)
            ->from('/katalog')
            ->post('/pesanan', $this->payload([
                ['menu_id' => $menu->id, 'jumlah' => 1],
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ]))
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors();

        $this->assertSame(5, $menu->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_invalid_payment_method_is_rejected(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs($user)
            ->from('/katalog')
            ->post('/pesanan', $this->payload([
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ], ['metode_bayar' => 'bitcoin']))
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors('metode_bayar');

        $this->assertSame(5, $menu->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_guest_and_non_pemesan_cannot_create_orders(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);
        $payload = $this->payload([['menu_id' => $menu->id, 'jumlah' => 1]]);

        $this->post('/pesanan', $payload)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->kasir()->create())
            ->post('/pesanan', $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->dapur()->create())
            ->post('/pesanan', $payload)
            ->assertForbidden();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $menu->fresh()->stok);
    }

    public function test_midtrans_payment_is_accepted_and_linked_to_the_order_code(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create(['harga' => 15000, 'stok' => 5]);

        $response = $this->actingAs($user)->post('/pesanan', $this->payload(
            [['menu_id' => $menu->id, 'jumlah' => 2]],
            ['metode_bayar' => PaymentMethod::Midtrans->value],
        ));

        $order = Order::query()->firstOrFail();
        $payment = $order->payment()->sole();

        $response
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('open_midtrans', true);

        $this->assertSame(PaymentMethod::Midtrans, $payment->metode_bayar);
        $this->assertSame($order->kode_pesanan, $payment->midtrans_order_id);
        $this->assertNull($payment->snap_token);
    }

    public function test_legacy_qris_and_transfer_methods_are_rejected(): void
    {
        $user = $this->pemesan();
        $menu = MenuItem::factory()->create(['stok' => 5]);

        foreach ([PaymentMethod::Qris, PaymentMethod::Transfer] as $method) {
            $this->actingAs($user)
                ->from('/katalog')
                ->post('/pesanan', $this->payload(
                    [['menu_id' => $menu->id, 'jumlah' => 1]],
                    ['metode_bayar' => $method->value],
                ))
                ->assertRedirect('/katalog')
                ->assertSessionHasErrors('metode_bayar');
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $menu->fresh()->stok);
    }

    private function pemesan(): User
    {
        return User::factory()->pemesan()->create(['nama_lengkap' => 'Siti Aminah']);
    }

    /**
     * @param  array<int, array{menu_id: int, jumlah: int}>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $items, array $overrides = []): array
    {
        return array_merge([
            'items' => $items,
            'metode_bayar' => PaymentMethod::Tunai->value,
            'catatan_pesanan' => null,
        ], $overrides);
    }
}
