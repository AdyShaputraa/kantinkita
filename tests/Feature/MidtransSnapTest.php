<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Concerns\InteractsWithMidtrans;
use Tests\TestCase;

class MidtransSnapTest extends TestCase
{
    use InteractsWithMidtrans;
    use RefreshDatabase;

    public function test_owner_can_create_a_snap_token(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);

        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-test-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v3/redirection/snap-test-token',
            ], 201),
        ]);

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertOk()
            ->assertJsonPath('token', 'snap-test-token')
            ->assertJsonPath('status', PaymentStatus::Menunggu->value)
            ->assertJsonMissingPath('server_key');

        $payment = $order->payment()->sole();

        $this->assertSame('snap-test-token', $payment->snap_token);
        $this->assertSame($order->kode_pesanan, $payment->midtrans_order_id);
        $this->assertNotNull($payment->snap_expires_at);

        Http::assertSent(function (Request $request) use ($order): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization')
                && $request['transaction_details']['order_id'] === $order->kode_pesanan
                && $request['transaction_details']['gross_amount'] === 20000
                && $request['expiry']['duration'] === 30;
        });
    }

    public function test_existing_token_is_reused_without_contacting_midtrans(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);
        $order->payment()->update([
            'snap_token' => 'existing-token',
            'snap_expires_at' => now()->addMinutes(10),
        ]);

        Http::fake();

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertOk()
            ->assertJsonPath('token', 'existing-token');

        Http::assertNothingSent();
    }

    public function test_expired_token_is_not_recreated(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);
        $order->payment()->update([
            'snap_token' => 'expired-token',
            'snap_expires_at' => now()->subMinute(),
        ]);

        Http::fake();

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_non_owner_cannot_create_a_snap_token(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $other = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);

        $this->actingAs($other)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertForbidden();
    }

    public function test_cash_payment_cannot_create_a_snap_token(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner, method: PaymentMethod::Tunai);

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertForbidden();
    }

    public function test_unconfigured_midtrans_returns_service_unavailable(): void
    {
        config()->set('services.midtrans.server_key', null);
        config()->set('services.midtrans.client_key', null);

        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertStatus(503);
    }

    public function test_fractional_total_is_rejected(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);
        $order->update(['total_harga' => 20000.50]);

        Http::fake();

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.snap', $order))
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_status_endpoint_reports_pending_payment(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);

        $this->actingAs($owner)
            ->getJson(route('orders.midtrans.status', $order))
            ->assertOk()
            ->assertJsonPath('status', PaymentStatus::Menunggu->value)
            ->assertJsonPath('can_pay', true);
    }

    public function test_sync_endpoint_marks_paid_status(): void
    {
        $this->configureMidtrans();
        $owner = User::factory()->pemesan()->create();
        $order = $this->createMidtransOrder($owner);

        $this->fakeMidtransStatus($this->midtransPayload($order, [
            'status_code' => '200',
            'transaction_status' => 'settlement',
        ]));

        $this->actingAs($owner)
            ->postJson(route('orders.midtrans.sync', $order))
            ->assertOk()
            ->assertJsonPath('status', PaymentStatus::Lunas->value);

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
    }
}
