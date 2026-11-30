<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\InteractsWithMidtrans;
use Tests\TestCase;

class MidtransReconcileTest extends TestCase
{
    use InteractsWithMidtrans;
    use RefreshDatabase;

    public function test_expired_pending_payment_is_cancelled_when_status_is_missing(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $order->payment()->update(['snap_expires_at' => now()->subMinutes(10)]);
        $menu = $order->items()->first()->menu;

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 404),
        ]);

        $this->artisan('midtrans:reconcile')->assertExitCode(0);

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(20, $menu->fresh()->stok);
        $this->assertDatabaseHas('payment_events', [
            'payment_id' => $order->payment->id,
            'source' => 'system_expiry',
            'event' => 'cancelled',
        ]);
    }

    public function test_paid_status_is_synced_by_the_scheduler_command(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $order->payment()->update(['snap_expires_at' => now()->subMinutes(10)]);

        $this->fakeMidtransStatus($this->midtransPayload($order, [
            'transaction_status' => 'settlement',
        ]));

        $this->artisan('midtrans:reconcile')->assertExitCode(0);

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
    }

    public function test_specific_order_argument_syncs_without_waiting_for_expiry(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();

        $this->fakeMidtransStatus($this->midtransPayload($order, [
            'transaction_status' => 'settlement',
        ]));

        $this->artisan('midtrans:reconcile', ['order' => $order->kode_pesanan])
            ->assertExitCode(0);

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
    }

    public function test_command_fails_when_midtrans_is_not_configured(): void
    {
        config()->set('services.midtrans.server_key', null);
        config()->set('services.midtrans.client_key', null);

        $this->artisan('midtrans:reconcile')->assertExitCode(1);
    }

    public function test_cancelled_snap_status_cancels_without_waiting_for_expiry(): void
    {
        $this->configureMidtrans();
        $order = $this->createMidtransOrder();
        $order->payment()->update([
            'snap_token' => 'snap-cancel-token',
            'snap_expires_at' => now()->addMinutes(30),
        ]);
        $menu = $order->items()->first()->menu;

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response(['error' => 'Access denied'], 403),
            'app.sandbox.midtrans.com/snap/v1/transactions/*/status' => Http::response(
                $this->midtransPayload($order, ['transaction_status' => 'cancel']),
                200,
            ),
        ]);

        $this->artisan('midtrans:reconcile', ['order' => $order->kode_pesanan])
            ->assertExitCode(0);

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(20, $menu->fresh()->stok);
    }
}
