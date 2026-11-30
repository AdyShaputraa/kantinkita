<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderQueueTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_queue_lists_only_today_active_orders_oldest_first(): void
    {
        $first = $this->createOrder();
        $second = $this->createOrder(['status_pesanan' => OrderStatus::Diproses]);
        $third = $this->createOrder(['status_pesanan' => OrderStatus::SiapDiambil]);

        $completed = $this->createOrder(['status_pesanan' => OrderStatus::Selesai]);
        $cancelled = $this->createOrder(['status_pesanan' => OrderStatus::Dibatalkan]);
        $yesterday = $this->createOrder();
        $yesterday->forceFill(['created_at' => now()->subDay()])->save();

        $response = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee($first->kode_pesanan)
            ->assertSee($second->kode_pesanan)
            ->assertSee($third->kode_pesanan)
            ->assertDontSee($completed->kode_pesanan)
            ->assertDontSee($cancelled->kode_pesanan)
            ->assertDontSee($yesterday->kode_pesanan);

        $html = $response->getContent();

        $this->assertLessThan(
            strpos($html, $second->kode_pesanan),
            strpos($html, $first->kode_pesanan),
            'Pesanan paling lama harus tampil lebih dulu.'
        );
    }

    public function test_queue_shows_empty_state_when_no_active_orders_today(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee('Belum ada pesanan aktif hari ini')
            ->assertSee('Pesanan baru akan muncul di sini.');
    }

    public function test_queue_shows_walk_in_badge_and_payment_status(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->createOrder([
            'user_id' => null,
            'kasir_id' => $kasir->id,
            'nama_pemesan' => 'Rina',
            'tipe_pesanan' => OrderType::WalkIn,
        ], ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($kasir)
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee('Rina')
            ->assertSee('Walk-in')
            ->assertSee('Lunas');
    }

    public function test_unpaid_order_offers_verify_and_cancel_actions(): void
    {
        $order = $this->createOrder();

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee(route('kasir.payments.verify', $order), false)
            ->assertSee(route('kasir.orders.cancel', $order), false)
            ->assertDontSee(route('kasir.orders.process', $order), false)
            ->assertDontSee(route('kasir.orders.complete', $order), false);
    }

    public function test_paid_order_offers_process_and_cancel_actions(): void
    {
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee(route('kasir.orders.process', $order), false)
            ->assertSee(route('kasir.orders.cancel', $order), false)
            ->assertDontSee(route('kasir.payments.verify', $order), false)
            ->assertDontSee(route('kasir.orders.complete', $order), false);
    }

    public function test_ready_order_offers_complete_action_only(): void
    {
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::SiapDiambil,
        ], ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee(route('kasir.orders.complete', $order), false)
            ->assertDontSee(route('kasir.orders.process', $order), false)
            ->assertDontSee(route('kasir.payments.verify', $order), false)
            ->assertDontSee(route('kasir.orders.cancel', $order), false);
    }

    public function test_processing_order_offers_ready_action(): void
    {
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::Diproses,
        ], ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee(route('kasir.orders.ready', $order), false)
            ->assertDontSee(route('kasir.orders.process', $order), false)
            ->assertDontSee(route('kasir.orders.complete', $order), false)
            ->assertDontSee(route('kasir.payments.verify', $order), false)
            ->assertDontSee(route('kasir.orders.cancel', $order), false);
    }

    public function test_cashier_can_process_paid_order_and_log_the_transition(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.process', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Diproses, $order->status_pesanan);

        $log = $order->statusLogs()->sole();

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $log->status_lama);
        $this->assertSame(OrderStatus::Diproses, $log->status_baru);
        $this->assertSame($kasir->id, $log->user_id);
    }

    public function test_unpaid_order_cannot_be_processed(): void
    {
        $order = $this->createOrder();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->from(route('kasir.orders.index'))
            ->post(route('kasir.orders.process', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_cashier_can_mark_processing_order_ready_and_log_the_transition(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::Diproses,
        ], ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.ready', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::SiapDiambil, $order->status_pesanan);

        $log = $order->statusLogs()->sole();

        $this->assertSame(OrderStatus::Diproses, $log->status_lama);
        $this->assertSame(OrderStatus::SiapDiambil, $log->status_baru);
        $this->assertSame($kasir->id, $log->user_id);
    }

    public function test_cashier_can_complete_ready_order_and_log_the_transition(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::SiapDiambil,
        ], ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.complete', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Selesai, $order->status_pesanan);

        $log = $order->statusLogs()->sole();

        $this->assertSame(OrderStatus::SiapDiambil, $log->status_lama);
        $this->assertSame(OrderStatus::Selesai, $log->status_baru);
        $this->assertSame($kasir->id, $log->user_id);
    }

    public function test_cashier_can_cancel_pending_order_and_restores_stock_once(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['harga' => 6000, 'stok' => 5]);
        $order = $this->createOrder(['total_harga' => 12000], [], $menu, 2);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Dibatalkan, $order->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(7, $menu->fresh()->stok);
        $this->assertSame(1, $order->statusLogs()->count());

        $this->actingAs($kasir)
            ->from(route('kasir.orders.index'))
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(7, $menu->fresh()->stok);
        $this->assertSame(1, $order->statusLogs()->count());
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from(route('kasir.orders.index'))
            ->post(route('kasir.orders.complete', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
    }

    public function test_pemesan_dapur_and_guest_cannot_access_queue(): void
    {
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/kasir/orders')
            ->assertForbidden();

        $this->actingAs(User::factory()->dapur()->create())
            ->get('/kasir/orders')
            ->assertForbidden();

        $this->actingAs(User::factory()->dapur()->create())
            ->post(route('kasir.orders.process', $order))
            ->assertForbidden();

        $this->post('/logout');

        $this->post(route('kasir.orders.process', $order))
            ->assertRedirect(route('login'));

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
    }

    public function test_admin_can_access_queue(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/kasir/orders')
            ->assertOk();
    }

    public function test_queue_paginates_fifteen_orders_per_page(): void
    {
        $orders = collect(range(1, 16))
            ->map(fn (): Order => $this->createOrder());

        $firstPage = $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders')
            ->assertOk()
            ->assertSee($orders[0]->kode_pesanan)
            ->assertSee($orders[14]->kode_pesanan)
            ->assertDontSee($orders[15]->kode_pesanan);

        $this->assertStringContainsString('page=2', $firstPage->getContent());

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?page=2')
            ->assertOk()
            ->assertSee($orders[15]->kode_pesanan)
            ->assertDontSee($orders[0]->kode_pesanan);
    }

    /**
     * @param  array<string, mixed>  $orderOverrides
     * @param  array<string, mixed>  $paymentOverrides
     */
    private function createOrder(
        array $orderOverrides = [],
        array $paymentOverrides = [],
        ?MenuItem $menu = null,
        int $quantity = 1,
    ): Order {
        $order = Order::create(array_merge([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 12000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
            'catatan_pesanan' => null,
        ], $orderOverrides));

        $order->payment()->create(array_merge([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
        ], $paymentOverrides));

        if ($menu instanceof MenuItem) {
            $order->items()->create([
                'menu_id' => $menu->id,
                'jumlah' => $quantity,
                'harga_satuan' => $menu->harga,
                'subtotal' => bcmul((string) $menu->harga, (string) $quantity, 2),
            ]);
        }

        return $order;
    }
}
