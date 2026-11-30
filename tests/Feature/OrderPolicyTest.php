<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Policies\OrderPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use RefreshDatabase;

    private int $orderSequence = 0;

    public function test_policy_is_registered(): void
    {
        $this->assertInstanceOf(OrderPolicy::class, Gate::getPolicyFor(Order::class));
    }

    public function test_view_allows_owner_cashier_admin_and_active_kitchen(): void
    {
        $owner = User::factory()->pemesan()->create();
        $other = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();
        $admin = User::factory()->admin()->create();

        $order = $this->createOrder([
            'user_id' => $owner->id,
            'status_pesanan' => OrderStatus::Diproses,
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $order));
        $this->assertFalse(Gate::forUser($other)->allows('view', $order));
        $this->assertTrue(Gate::forUser($kasir)->allows('view', $order));
        $this->assertTrue(Gate::forUser($dapur)->allows('view', $order));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $order));

        $order->update(['status_pesanan' => OrderStatus::SiapDiambil]);
        $this->assertTrue(Gate::forUser($dapur)->allows('view', $order->fresh()));

        $order->update(['status_pesanan' => OrderStatus::Selesai]);
        $this->assertFalse(Gate::forUser($dapur)->allows('view', $order->fresh()));
    }

    public function test_cancel_requires_cashier_and_pending_status(): void
    {
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();
        $admin = User::factory()->admin()->create();
        $order = $this->createOrder(['status_pesanan' => OrderStatus::MenungguKonfirmasi]);

        $this->assertTrue(Gate::forUser($kasir)->allows('cancel', $order));
        $this->assertTrue(Gate::forUser($admin)->allows('cancel', $order));
        $this->assertFalse(Gate::forUser($dapur)->allows('cancel', $order));

        $order->update(['status_pesanan' => OrderStatus::Diproses]);

        $this->assertFalse(Gate::forUser($kasir)->allows('cancel', $order->fresh()));
        $this->assertFalse(Gate::forUser($admin)->allows('cancel', $order->fresh()));
    }

    public function test_verify_payment_requires_cashier_and_pending_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();
        $admin = User::factory()->admin()->create();
        $order = $this->createOrder();
        $payment = $this->createPayment($order, ['status_bayar' => PaymentStatus::Menunggu]);

        $this->assertTrue(Gate::forUser($kasir)->allows('verifyPayment', $order));
        $this->assertTrue(Gate::forUser($admin)->allows('verifyPayment', $order));
        $this->assertFalse(Gate::forUser($dapur)->allows('verifyPayment', $order));

        $payment->update(['status_bayar' => PaymentStatus::Lunas]);
        $order->unsetRelation('payment');

        $this->assertFalse(Gate::forUser($kasir)->allows('verifyPayment', $order));
        $this->assertFalse(Gate::forUser($admin)->allows('verifyPayment', $order));
    }

    public function test_cancelled_order_cannot_verify_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder(['status_pesanan' => OrderStatus::Dibatalkan]);
        $this->createPayment($order, ['status_bayar' => PaymentStatus::Menunggu]);

        $this->assertFalse(Gate::forUser($kasir)->allows('verifyPayment', $order));
    }

    public function test_transition_to_requires_valid_transition_and_role(): void
    {
        $kasir = User::factory()->kasir()->create();
        $dapur = User::factory()->dapur()->create();
        $admin = User::factory()->admin()->create();
        $order = $this->createOrder(['status_pesanan' => OrderStatus::MenungguKonfirmasi]);
        $this->createPayment($order, ['status_bayar' => PaymentStatus::Lunas]);

        $this->assertTrue($this->allowsTransition($kasir, $order, OrderStatus::Diproses));
        $this->assertTrue($this->allowsTransition($admin, $order, OrderStatus::Diproses));
        $this->assertFalse($this->allowsTransition($dapur, $order, OrderStatus::Diproses));
        $this->assertFalse($this->allowsTransition($kasir, $order, OrderStatus::Selesai));

        $order->update(['status_pesanan' => OrderStatus::Diproses]);

        $this->assertTrue($this->allowsTransition($dapur, $order->fresh(), OrderStatus::SiapDiambil));
        $this->assertTrue($this->allowsTransition($kasir, $order->fresh(), OrderStatus::SiapDiambil));
        $this->assertFalse($this->allowsTransition($dapur, $order->fresh(), OrderStatus::Selesai));

        $order->update(['status_pesanan' => OrderStatus::SiapDiambil]);

        $this->assertTrue($this->allowsTransition($kasir, $order->fresh(), OrderStatus::Selesai));
        $this->assertFalse($this->allowsTransition($dapur, $order->fresh(), OrderStatus::Selesai));

        $order->update(['status_pesanan' => OrderStatus::Selesai]);

        $this->assertFalse($this->allowsTransition($kasir, $order->fresh(), OrderStatus::Dibatalkan));
        $this->assertFalse($this->allowsTransition($admin, $order->fresh(), OrderStatus::Diproses));
    }

    public function test_transition_to_processing_requires_paid_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder(['status_pesanan' => OrderStatus::MenungguKonfirmasi]);
        $payment = $this->createPayment($order, ['status_bayar' => PaymentStatus::Menunggu]);

        $this->assertFalse($this->allowsTransition($kasir, $order, OrderStatus::Diproses));

        $payment->update(['status_bayar' => PaymentStatus::Lunas]);
        $order->unsetRelation('payment');

        $this->assertTrue($this->allowsTransition($kasir, $order, OrderStatus::Diproses));
    }

    private function allowsTransition(User $user, Order $order, OrderStatus $status): bool
    {
        return Gate::forUser($user)->allows('transitionTo', [$order, $status]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function test_verify_payment_only_allows_manual_methods(): void
    {
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder(['user_id' => User::factory()->pemesan()->create()->id]);
        $this->createPayment($order, ['metode_bayar' => PaymentMethod::Midtrans]);

        $this->assertFalse(Gate::forUser($kasir)->allows('verifyPayment', $order));

        $order->payment()->update(['metode_bayar' => PaymentMethod::Qris]);
        $order->unsetRelation('payment');

        $this->assertFalse(Gate::forUser($kasir)->allows('verifyPayment', $order));

        $order->payment()->update(['metode_bayar' => PaymentMethod::Tunai]);
        $order->unsetRelation('payment');

        $this->assertTrue(Gate::forUser($kasir)->allows('verifyPayment', $order));
    }

    public function test_pay_with_midtrans_requires_the_owner_and_pending_payment(): void
    {
        $owner = User::factory()->pemesan()->create();
        $other = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder([
            'user_id' => $owner->id,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
        ]);
        $this->createPayment($order, ['metode_bayar' => PaymentMethod::Midtrans]);

        $this->assertTrue(Gate::forUser($owner)->allows('payWithMidtrans', $order));
        $this->assertFalse(Gate::forUser($other)->allows('payWithMidtrans', $order));
        $this->assertFalse(Gate::forUser($kasir)->allows('payWithMidtrans', $order));

        $order->payment()->update(['status_bayar' => PaymentStatus::Lunas]);
        $order->unsetRelation('payment');

        $this->assertFalse(Gate::forUser($owner)->allows('payWithMidtrans', $order));
    }

    public function test_cancel_blocks_paid_midtrans_but_not_paid_cash(): void
    {
        $kasir = User::factory()->kasir()->create();
        $midtrans = $this->createOrder(['user_id' => User::factory()->pemesan()->create()->id]);
        $this->createPayment($midtrans, [
            'metode_bayar' => PaymentMethod::Midtrans,
            'status_bayar' => PaymentStatus::Lunas,
        ]);

        $cash = $this->createOrder(['user_id' => User::factory()->pemesan()->create()->id]);
        $this->createPayment($cash, [
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Lunas,
        ]);

        $this->assertFalse(Gate::forUser($kasir)->allows('cancel', $midtrans));
        $this->assertTrue(Gate::forUser($kasir)->allows('cancel', $cash));
    }

    private function createOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->orderSequence),
            'nama_pemesan' => 'Rina',
            'tipe_pesanan' => OrderType::WalkIn,
            'total_harga' => 20000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPayment(Order $order, array $overrides = []): Payment
    {
        return Payment::create(array_merge([
            'order_id' => $order->id,
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
        ], $overrides));
    }
}
