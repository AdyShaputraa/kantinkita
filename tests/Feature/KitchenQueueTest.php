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
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KitchenQueueTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_kitchen_queue_shows_only_paid_processing_orders_by_default(): void
    {
        $visible = $this->createOrder(OrderStatus::Diproses, PaymentStatus::Lunas);
        $unpaid = $this->createOrder(OrderStatus::Diproses, PaymentStatus::Menunggu);
        $pending = $this->createOrder(OrderStatus::MenungguKonfirmasi, PaymentStatus::Lunas);
        $ready = $this->createOrder(OrderStatus::SiapDiambil, PaymentStatus::Lunas);

        $this->actingAs(User::factory()->dapur()->create())
            ->get('/dapur/queue')
            ->assertOk()
            ->assertSee($visible->kode_pesanan)
            ->assertDontSee($unpaid->kode_pesanan)
            ->assertDontSee($pending->kode_pesanan)
            ->assertDontSee($ready->kode_pesanan);
    }

    public function test_kitchen_queue_filters_ready_orders_and_ignores_invalid_status(): void
    {
        $processing = $this->createOrder(OrderStatus::Diproses, PaymentStatus::Lunas);
        $ready = $this->createOrder(OrderStatus::SiapDiambil, PaymentStatus::Lunas);

        $this->actingAs(User::factory()->dapur()->create())
            ->get('/dapur/queue?status=siap_diambil')
            ->assertOk()
            ->assertSee($ready->kode_pesanan)
            ->assertDontSee($processing->kode_pesanan);

        $this->actingAs(User::factory()->dapur()->create())
            ->get('/dapur/queue?status=selesai')
            ->assertOk()
            ->assertSee($processing->kode_pesanan)
            ->assertDontSee($ready->kode_pesanan);
    }

    public function test_kitchen_queue_shows_items_quantities_notes_and_no_prices(): void
    {
        $order = $this->createOrder(OrderStatus::Diproses, PaymentStatus::Lunas, [
            ['Nasi Goreng', 2],
            ['Es Teh', 3],
        ], 'Tanpa sambal');

        $this->actingAs(User::factory()->dapur()->create())
            ->get('/dapur/queue')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Nasi Goreng')
            ->assertSee('2x')
            ->assertSee('Es Teh')
            ->assertSee('3x')
            ->assertSee('Tanpa sambal')
            ->assertSee('Lunas')
            ->assertDontSee('Rp')
            ->assertDontSee('Total');
    }

    public function test_kitchen_queue_sorts_oldest_updated_order_first(): void
    {
        $older = $this->createOrder(
            OrderStatus::Diproses,
            PaymentStatus::Lunas,
            updatedAt: now()->subMinutes(10),
        );

        $newer = $this->createOrder(
            OrderStatus::Diproses,
            PaymentStatus::Lunas,
            updatedAt: now()->subMinutes(2),
        );

        $html = $this->actingAs(User::factory()->dapur()->create())
            ->get('/dapur/queue')
            ->assertOk()
            ->getContent();

        $this->assertLessThan(
            strpos($html, $newer->kode_pesanan),
            strpos($html, $older->kode_pesanan),
            'Pesanan yang paling lama diproses harus tampil lebih dulu.'
        );
    }

    public function test_kitchen_can_mark_order_ready_and_it_leaves_processing_queue(): void
    {
        $order = $this->createOrder(OrderStatus::Diproses, PaymentStatus::Lunas);
        $dapur = User::factory()->dapur()->create();

        $this->actingAs($dapur)
            ->post(route('dapur.orders.ready', $order))
            ->assertRedirect(route('dapur.queue'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::SiapDiambil, $order->status_pesanan);

        $log = $order->statusLogs()->sole();

        $this->assertSame(OrderStatus::Diproses, $log->status_lama);
        $this->assertSame(OrderStatus::SiapDiambil, $log->status_baru);
        $this->assertSame($dapur->id, $log->user_id);

        $this->actingAs($dapur)
            ->get('/dapur/queue')
            ->assertOk();

        $this->actingAs($dapur)
            ->get('/dapur/queue')
            ->assertOk()
            ->assertDontSee($order->kode_pesanan);

        $this->actingAs($dapur)
            ->get('/dapur/queue?status=siap_diambil')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Pesanan ini sudah siap dan menunggu diambil.');
    }

    public function test_kitchen_cannot_process_complete_or_cancel(): void
    {
        $order = $this->createOrder(OrderStatus::Diproses, PaymentStatus::Lunas);
        $dapur = User::factory()->dapur()->create();

        $this->actingAs($dapur)
            ->post(route('kasir.orders.process', $order))
            ->assertForbidden();

        $this->actingAs($dapur)
            ->post(route('kasir.orders.complete', $order))
            ->assertForbidden();

        $this->actingAs($dapur)
            ->post(route('kasir.orders.cancel', $order))
            ->assertForbidden();

        $this->assertSame(OrderStatus::Diproses, $order->fresh()->status_pesanan);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_kitchen_and_cashier_queues_are_isolated_by_role(): void
    {
        $this->actingAs(User::factory()->dapur()->create())
            ->get('/kasir/orders')
            ->assertForbidden();

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/dapur/queue')
            ->assertForbidden();
    }

    public function test_pemesan_and_guest_cannot_open_kitchen_queue(): void
    {
        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/dapur/queue')
            ->assertForbidden();

        $this->post('/logout');

        $this->get('/dapur/queue')
            ->assertRedirect(route('login'));
    }

    public function test_kitchen_queue_shows_empty_state_for_both_filters(): void
    {
        $dapur = User::factory()->dapur()->create();

        $this->actingAs($dapur)
            ->get('/dapur/queue')
            ->assertOk()
            ->assertSee('Tidak ada pesanan yang perlu disiapkan')
            ->assertSee('Pesanan lunas berstatus Diproses akan muncul di sini.');

        $this->actingAs($dapur)
            ->get('/dapur/queue?status=siap_diambil')
            ->assertOk()
            ->assertSee('Belum ada pesanan siap diambil')
            ->assertSee('Pesanan yang sudah siap akan muncul di sini.');
    }

    /**
     * @param  array<int, array{0: string, 1: int}>  $items
     */
    private function createOrder(
        OrderStatus $status,
        PaymentStatus $paymentStatus,
        array $items = [],
        ?string $notes = null,
        ?Carbon $updatedAt = null,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 25000,
            'status_pesanan' => $status,
            'catatan_pesanan' => $notes,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas ? now() : null,
        ]);

        foreach ($items as [$name, $quantity]) {
            $menu = MenuItem::factory()->create([
                'nama_menu' => $name,
                'harga' => 5000,
            ]);

            $order->items()->create([
                'menu_id' => $menu->id,
                'jumlah' => $quantity,
                'harga_satuan' => 5000,
                'subtotal' => 5000 * $quantity,
            ]);
        }

        $order->forceFill(['updated_at' => $updatedAt ?? now()])->save();

        return $order;
    }
}
