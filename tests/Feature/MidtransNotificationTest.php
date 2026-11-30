<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderStatusLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\InteractsWithMidtrans;
use Tests\TestCase;

class MidtransNotificationTest extends TestCase
{
    use InteractsWithMidtrans;
    use RefreshDatabase;

    public function test_settlement_notification_marks_payment_paid_without_cashier(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $status = $this->midtransPayload($order, ['transaction_status' => 'settlement']);

        $this->fakeMidtransStatus($status);

        $this->postJson(route('midtrans.notification'), $status)
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $payment = $order->payment()->sole();

        $this->assertSame(PaymentStatus::Lunas, $payment->status_bayar);
        $this->assertNotNull($payment->waktu_bayar);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $payment->id,
            'source' => 'midtrans_notification',
            'event' => 'paid',
            'signature_valid' => true,
        ]);
    }

    public function test_invalid_signature_is_rejected_without_calling_midtrans(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $payload = $this->midtransPayload($order, ['signature_key' => 'invalid-signature']);

        Http::fake();

        $this->postJson(route('midtrans.notification'), $payload)
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'invalid_signature',
            'signature_valid' => false,
        ]);
        Http::assertNothingSent();
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $gross = '99999.00';
        $payload = $this->midtransPayload($order, [
            'gross_amount' => $gross,
            'signature_key' => $this->midtransSignature($order->kode_pesanan, '200', $gross),
        ]);

        Http::fake();

        $this->postJson(route('midtrans.notification'), $payload)
            ->assertStatus(400);

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'amount_mismatch',
        ]);
        Http::assertNothingSent();
    }

    public function test_unknown_order_is_rejected(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $payload = $this->midtransPayload($order, ['order_id' => 'KNT-TIDAK-ADA']);

        $this->postJson(route('midtrans.notification'), $payload)
            ->assertNotFound();
    }

    public function test_duplicate_notification_keeps_the_first_payment_time(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $status = $this->midtransPayload($order, ['transaction_status' => 'settlement']);

        $this->fakeMidtransStatus($status);
        $this->postJson(route('midtrans.notification'), $status)->assertOk();

        $first = $order->payment()->sole()->waktu_bayar;
        $this->assertNotNull($first);

        $this->travel(5)->minutes();
        $this->postJson(route('midtrans.notification'), $status)->assertOk();

        $payment = $order->payment()->sole();

        $this->assertSame(PaymentStatus::Lunas, $payment->status_bayar);
        $this->assertTrue($first->equalTo($payment->waktu_bayar));
        $this->assertSame(2, $payment->events()->count());
    }

    public function test_pending_after_paid_does_not_downgrade_status(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $settlement = $this->midtransPayload($order, ['transaction_status' => 'settlement']);

        $this->fakeMidtransStatus($settlement);
        $this->postJson(route('midtrans.notification'), $settlement)->assertOk();

        $pending = $this->midtransPayload($order, ['transaction_status' => 'pending', 'status_code' => '201']);
        $this->fakeMidtransStatus($pending);
        $this->postJson(route('midtrans.notification'), $pending)->assertOk();

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
    }

    public function test_challenge_status_overrides_the_notification_payload(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $settlement = $this->midtransPayload($order, ['transaction_status' => 'settlement']);
        $pending = $this->midtransPayload($order, ['transaction_status' => 'pending', 'status_code' => '201']);

        $this->fakeMidtransStatus($pending);
        $this->postJson(route('midtrans.notification'), $settlement)->assertOk();

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'pending',
        ]);
    }

    public function test_capture_with_challenge_fraud_is_not_paid(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $payload = $this->midtransPayload($order, [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]);

        $this->fakeMidtransStatus($payload);
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
    }

    public function test_expire_cancels_order_and_restocks_exactly_once(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $menu = $order->items()->first()->menu;
        $this->assertSame(18, $menu->stok);

        $payload = $this->midtransPayload($order, ['transaction_status' => 'expire']);
        $this->fakeMidtransStatus($payload);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(20, $menu->fresh()->stok);
        $this->assertSame(2, $order->statusLogs()->count());
        $this->assertSame(1, OrderStatusLog::query()->where('actor_type', 'system')->count());
        $this->assertNull(OrderStatusLog::query()->where('actor_type', 'system')->sole()->user_id);

        $this->actingAs($order->pemesan)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Sistem');
    }

    public function test_settlement_after_cancel_does_not_resurrect_the_order(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder(
            paymentStatus: PaymentStatus::Dibatalkan,
            orderStatus: OrderStatus::Dibatalkan,
        );

        $payload = $this->midtransPayload($order, ['transaction_status' => 'settlement']);
        $this->fakeMidtransStatus($payload);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'settlement_after_cancel',
        ]);
    }

    public function test_challenge_failure_returns_server_error_and_keeps_status(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $payload = $this->midtransPayload($order);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response(['message' => 'error'], 500),
        ]);

        $this->postJson(route('midtrans.notification'), $payload)->assertStatus(500);

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
    }

    public function test_missing_transaction_is_logged_and_stays_pending(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $payload = $this->midtransPayload($order);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 404),
        ]);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'status_not_found',
        ]);
    }

    public function test_reversal_after_paid_cancels_a_pending_order(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder(paymentStatus: PaymentStatus::Lunas);
        $menu = $order->items()->first()->menu;

        $payload = $this->midtransPayload($order, ['transaction_status' => 'deny']);
        $this->fakeMidtransStatus($payload);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(20, $menu->fresh()->stok);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'reversal_after_paid',
        ]);
    }

    public function test_reversal_after_paid_keeps_a_processed_order_for_review(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder(
            paymentStatus: PaymentStatus::Lunas,
            orderStatus: OrderStatus::Diproses,
        );

        $payload = $this->midtransPayload($order, ['transaction_status' => 'deny']);
        $this->fakeMidtransStatus($payload);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(OrderStatus::Diproses, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'event' => 'reversal_after_paid',
        ]);
    }

    public function test_challenge_uses_snap_status_when_core_api_is_forbidden(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $order->payment()->update(['snap_token' => 'snap-settlement-token']);

        $payload = $this->midtransPayload($order, ['transaction_status' => 'settlement']);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response(['error' => 'Access denied'], 403),
            'app.sandbox.midtrans.com/snap/v1/transactions/*/status' => Http::response(
                $this->midtransPayload($order, ['transaction_status' => 'settlement']),
                200,
            ),
        ]);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'source' => 'midtrans_notification',
            'event' => 'paid',
        ]);
    }
}
