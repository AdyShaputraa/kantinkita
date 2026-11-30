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

class WalkInOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_create_walk_in_order(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga' => 12000,
            'stok' => 10,
        ]);

        $response = $this->actingAs($kasir)->post('/kasir/orders/walk-in', [
            'nama_pemesan' => '  Rina  ',
            'items' => [
                ['menu_id' => $menu->id, 'jumlah' => 2],
            ],
            'metode_bayar' => PaymentMethod::Tunai->value,
            'catatan_pesanan' => 'Pedas',
        ]);

        $response
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order = Order::query()->firstOrFail();

        $this->assertNull($order->user_id);
        $this->assertSame($kasir->id, $order->kasir_id);
        $this->assertSame('Rina', $order->nama_pemesan);
        $this->assertSame(OrderType::WalkIn, $order->tipe_pesanan);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->status_pesanan);
        $this->assertSame('24000.00', $order->total_harga);
        $this->assertSame('Pedas', $order->catatan_pesanan);
        $this->assertMatchesRegularExpression('/^KNT-\d{8}-\d{3,4}$/', $order->kode_pesanan);

        $item = $order->items()->firstOrFail();

        $this->assertSame($menu->id, $item->menu_id);
        $this->assertSame(2, $item->jumlah);
        $this->assertSame('12000.00', $item->harga_satuan);
        $this->assertSame('24000.00', $item->subtotal);

        $payment = $order->payment()->firstOrFail();

        $this->assertSame(PaymentMethod::Tunai, $payment->metode_bayar);
        $this->assertSame(PaymentStatus::Menunggu, $payment->status_bayar);

        $log = $order->statusLogs()->firstOrFail();

        $this->assertSame($kasir->id, $log->user_id);
        $this->assertNull($log->status_lama);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $log->status_baru);

        $this->assertSame(8, $menu->fresh()->stok);
        $this->assertSame(1, $order->payment()->count());
        $this->assertSame(1, $order->statusLogs()->count());
        $this->assertSame(0, Order::query()->whereNotNull('user_id')->count());
    }

    public function test_customer_name_is_required(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $response = $this->actingAs($kasir)
            ->from(route('kasir.orders.walk-in.create'))
            ->followingRedirects()
            ->post('/kasir/orders/walk-in', [
                'nama_pemesan' => '   ',
                'items' => [
                    ['menu_id' => $menu->id, 'jumlah' => 1],
                ],
                'metode_bayar' => PaymentMethod::Tunai->value,
            ]);

        $response
            ->assertOk()
            ->assertSee('Nama pelanggan wajib diisi.');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $menu->fresh()->stok);
    }

    public function test_insufficient_stock_rejects_walk_in_order(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng', 'stok' => 1]);

        $response = $this->actingAs($kasir)
            ->from(route('kasir.orders.walk-in.create'))
            ->followingRedirects()
            ->post('/kasir/orders/walk-in', [
                'nama_pemesan' => 'Rina',
                'items' => [
                    ['menu_id' => $menu->id, 'jumlah' => 2],
                ],
                'metode_bayar' => PaymentMethod::Tunai->value,
            ]);

        $response
            ->assertOk()
            ->assertSee('sisa 1');

        $this->assertSame(1, $menu->fresh()->stok);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, OrderItem::query()->count());
        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, OrderStatusLog::query()->count());
    }

    public function test_empty_items_are_rejected(): void
    {
        $kasir = User::factory()->kasir()->create();

        $response = $this->actingAs($kasir)
            ->from(route('kasir.orders.walk-in.create'))
            ->followingRedirects()
            ->post('/kasir/orders/walk-in', [
                'nama_pemesan' => 'Rina',
                'items' => [],
                'metode_bayar' => PaymentMethod::Tunai->value,
            ]);

        $response
            ->assertOk()
            ->assertSee('Pilih minimal satu menu.');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_walk_in_form_lists_active_menu_and_cart(): void
    {
        $kasir = User::factory()->kasir()->create();
        $active = MenuItem::factory()->create(['nama_menu' => 'Nasi Aktif', 'stok' => 5]);
        MenuItem::factory()->nonaktif()->create(['nama_menu' => 'Menu Nonaktif']);

        $this->actingAs($kasir)
            ->get(route('kasir.orders.walk-in.create'))
            ->assertOk()
            ->assertSee('Pesanan Walk-in')
            ->assertSee('Nama pelanggan')
            ->assertSee('name="nama_pemesan"', false)
            ->assertSee('action="'.route('kasir.orders.walk-in.store').'"', false)
            ->assertSee('name="metode_bayar"', false)
            ->assertSee('value="tunai"', false)
            ->assertDontSee('value="midtrans"', false)
            ->assertSee('Simpan Pesanan')
            ->assertSee('x-data="cart(', false)
            ->assertSee($active->nama_menu)
            ->assertDontSee('Menu Nonaktif');
    }

    public function test_walk_in_rejects_non_cash_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['stok' => 5]);

        $this->actingAs($kasir)
            ->from(route('kasir.orders.walk-in.create'))
            ->post(route('kasir.orders.walk-in.store'), [
                'nama_pemesan' => 'Rina',
                'items' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'metode_bayar' => PaymentMethod::Midtrans->value,
            ])
            ->assertRedirect(route('kasir.orders.walk-in.create'))
            ->assertSessionHasErrors('metode_bayar');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $menu->fresh()->stok);
    }

    public function test_pemesan_and_dapur_cannot_access_or_store_walk_in_order(): void
    {
        $menu = MenuItem::factory()->create(['stok' => 5]);
        $payload = [
            'nama_pemesan' => 'Rina',
            'items' => [
                ['menu_id' => $menu->id, 'jumlah' => 1],
            ],
            'metode_bayar' => PaymentMethod::Tunai->value,
        ];

        $pemesan = User::factory()->pemesan()->create();

        $this->actingAs($pemesan)
            ->get(route('kasir.orders.walk-in.create'))
            ->assertForbidden();

        $this->actingAs($pemesan)
            ->post('/kasir/orders/walk-in', $payload)
            ->assertForbidden();

        $dapur = User::factory()->dapur()->create();

        $this->actingAs($dapur)
            ->get(route('kasir.orders.walk-in.create'))
            ->assertForbidden();

        $this->actingAs($dapur)
            ->post('/kasir/orders/walk-in', $payload)
            ->assertForbidden();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $menu->fresh()->stok);
    }

    public function test_guest_is_redirected_from_walk_in_form(): void
    {
        $this->get(route('kasir.orders.walk-in.create'))
            ->assertRedirect(route('login'));
    }
}
