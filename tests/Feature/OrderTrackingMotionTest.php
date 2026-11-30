<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingMotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_page_exposes_motion_hooks_and_copy_action(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner, OrderStatus::SiapDiambil);

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('data-motion="order-tracking"', false)
            ->assertSee('data-stepper-fill', false)
            ->assertSee('data-progress="0.6667"', false)
            ->assertSee('data-copy-code="'.$order->kode_pesanan.'"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('data-status-pop', false)
            ->assertSee('data-timeline', false)
            ->assertSee('data-timeline-item', false);
    }

    public function test_cancelled_order_marks_the_cancelled_step_without_status_pop(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner, OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan);

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('data-progress="0.0000"', false)
            ->assertSee('data-step-state="cancelled"', false)
            ->assertDontSee('data-status-pop', false);
    }

    public function test_history_page_exposes_progress_rail_and_card_hooks(): void
    {
        $owner = User::factory()->pemesan()->create();
        $this->createOrder($owner, OrderStatus::SiapDiambil);

        $this->actingAs($owner)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('data-order-list', false)
            ->assertSee('data-order-card', false)
            ->assertSee('data-progress-fill', false)
            ->assertSee('data-progress="0.6667"', false)
            ->assertSee('data-order-dot', false);
    }

    private function createOrder(
        User $owner,
        OrderStatus $status,
        PaymentStatus $paymentStatus = PaymentStatus::Lunas,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => 'KNT-20261130-001',
            'user_id' => $owner->id,
            'kasir_id' => null,
            'nama_pemesan' => $owner->nama_lengkap,
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 12000,
            'status_pesanan' => $status,
            'catatan_pesanan' => null,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas ? now() : null,
        ]);

        $order->statusLogs()->create([
            'user_id' => $owner->id,
            'status_lama' => null,
            'status_baru' => OrderStatus::MenungguKonfirmasi,
        ]);

        return $order;
    }
}
