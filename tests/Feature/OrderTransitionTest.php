<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderTransitionTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_kitchen_can_mark_processing_order_ready(): void
    {
        $dapur = User::factory()->dapur()->create();
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::Diproses,
        ], ['status_bayar' => PaymentStatus::Lunas]);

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
        $this->assertNotNull($log->created_at);
    }

    public function test_kitchen_cannot_mark_pending_order_ready(): void
    {
        $order = $this->createOrder();

        $this->actingAs(User::factory()->dapur()->create())
            ->from(route('dapur.queue'))
            ->post(route('dapur.orders.ready', $order))
            ->assertRedirect(route('dapur.queue'))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_kitchen_cannot_complete_or_cancel_and_cashier_cannot_open_kitchen_queue(): void
    {
        $dapur = User::factory()->dapur()->create();
        $order = $this->createOrder([
            'status_pesanan' => OrderStatus::SiapDiambil,
        ], ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($dapur)
            ->post(route('kasir.orders.complete', $order))
            ->assertForbidden();

        $this->actingAs($dapur)
            ->post(route('kasir.orders.cancel', $order))
            ->assertForbidden();

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/dapur/queue')
            ->assertForbidden();

        $this->assertSame(OrderStatus::SiapDiambil, $order->fresh()->status_pesanan);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_full_transition_chain_logs_one_entry_per_step_with_actors(): void
    {
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.process', $order))
            ->assertRedirect(route('kasir.orders.index'));

        $this->actingAs($dapur)
            ->post(route('dapur.orders.ready', $order->fresh()))
            ->assertRedirect(route('dapur.queue'));

        $this->actingAs($kasir)
            ->post(route('kasir.orders.complete', $order->fresh()))
            ->assertRedirect(route('kasir.orders.index'));

        $order->refresh();

        $this->assertSame(OrderStatus::Selesai, $order->status_pesanan);

        $logs = $order->statusLogs()->orderBy('id')->get();

        $this->assertCount(3, $logs);

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $logs[0]->status_lama);
        $this->assertSame(OrderStatus::Diproses, $logs[0]->status_baru);
        $this->assertSame($kasir->id, $logs[0]->user_id);

        $this->assertSame(OrderStatus::Diproses, $logs[1]->status_lama);
        $this->assertSame(OrderStatus::SiapDiambil, $logs[1]->status_baru);
        $this->assertSame($dapur->id, $logs[1]->user_id);

        $this->assertSame(OrderStatus::SiapDiambil, $logs[2]->status_lama);
        $this->assertSame(OrderStatus::Selesai, $logs[2]->status_baru);
        $this->assertSame($kasir->id, $logs[2]->user_id);

        $this->assertTrue($logs->every(fn ($log): bool => $log->created_at !== null));
    }

    public function test_pending_order_cannot_jump_to_completed(): void
    {
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs(User::factory()->kasir()->create())
            ->from(route('kasir.orders.index'))
            ->post(route('kasir.orders.complete', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_terminal_orders_cannot_transition(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach ([OrderStatus::Selesai, OrderStatus::Dibatalkan] as $status) {
            $order = $this->createOrder([
                'status_pesanan' => $status,
            ], ['status_bayar' => PaymentStatus::Lunas]);

            $this->actingAs($kasir)
                ->from(route('kasir.orders.index'))
                ->post(route('kasir.orders.process', $order))
                ->assertRedirect(route('kasir.orders.index'))
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $order->fresh()->status_pesanan);
            $this->assertSame(0, $order->statusLogs()->count());
        }
    }

    public function test_service_rejects_invalid_transition_with_validation_exception(): void
    {
        $order = $this->createOrder();
        $kasir = User::factory()->kasir()->create();

        $this->expectException(ValidationException::class);

        app(OrderService::class)->transition($order, OrderStatus::Selesai, $kasir);
    }

    /**
     * @param  array<string, mixed>  $orderOverrides
     * @param  array<string, mixed>  $paymentOverrides
     */
    private function createOrder(array $orderOverrides = [], array $paymentOverrides = []): Order
    {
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

        return $order;
    }
}
