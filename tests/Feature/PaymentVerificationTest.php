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

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_verify_pending_payment(): void
    {
        $order = $this->createOrder();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $payment = $order->payment()->sole();

        $this->assertSame(PaymentStatus::Lunas, $payment->status_bayar);
        $this->assertNotNull($payment->waktu_bayar);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status_bayar' => PaymentStatus::Lunas->value,
        ]);
    }

    public function test_admin_can_verify_pending_payment(): void
    {
        $order = $this->createOrder();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('kasir.payments.verify', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Lunas, $order->payment()->sole()->status_bayar);
    }

    public function test_repeated_verification_keeps_the_first_payment_time(): void
    {
        $order = $this->createOrder();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertSessionHas('success');

        $firstTimestamp = $order->payment()->sole()->waktu_bayar;
        $this->assertNotNull($firstTimestamp);

        $this->travel(5)->minutes();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status');

        $payment = $order->payment()->sole();

        $this->assertSame(PaymentStatus::Lunas, $payment->status_bayar);
        $this->assertTrue($firstTimestamp->equalTo($payment->waktu_bayar));
    }

    public function test_pemesan_and_dapur_cannot_verify_payment(): void
    {
        $order = $this->createOrder();

        $this->actingAs(User::factory()->pemesan()->create())
            ->post(route('kasir.payments.verify', $order))
            ->assertForbidden();

        $this->actingAs(User::factory()->dapur()->create())
            ->post(route('kasir.payments.verify', $order))
            ->assertForbidden();

        $payment = $order->payment()->sole();

        $this->assertSame(PaymentStatus::Menunggu, $payment->status_bayar);
        $this->assertNull($payment->waktu_bayar);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $order = $this->createOrder();

        $this->post(route('kasir.payments.verify', $order))
            ->assertRedirect(route('login'));

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
    }

    public function test_cancelled_order_cannot_be_verified(): void
    {
        $order = $this->createOrder(['status_pesanan' => OrderStatus::Dibatalkan]);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertForbidden();

        $payment = $order->payment()->sole();

        $this->assertSame(PaymentStatus::Menunggu, $payment->status_bayar);
        $this->assertNull($payment->waktu_bayar);
    }

    public function test_cancelled_payment_cannot_be_verified(): void
    {
        $order = $this->createOrder(paymentOverrides: ['status_bayar' => PaymentStatus::Dibatalkan]);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
    }

    public function test_midtrans_payment_cannot_be_verified_manually(): void
    {
        $order = $this->createOrder(paymentOverrides: ['metode_bayar' => PaymentMethod::Midtrans]);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
    }

    public function test_legacy_qris_payment_cannot_be_verified_manually(): void
    {
        $order = $this->createOrder(paymentOverrides: ['metode_bayar' => PaymentMethod::Qris]);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)
            ->post(route('kasir.payments.verify', $order))
            ->assertForbidden();

        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
    }

    public function test_verify_button_is_only_visible_to_cashier_and_admin(): void
    {
        $owner = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();
        $admin = User::factory()->admin()->create();
        $dapur = User::factory()->dapur()->create();
        $order = $this->createOrder([
            'user_id' => $owner->id,
            'status_pesanan' => OrderStatus::Diproses,
        ]);

        $this->actingAs($kasir)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Tandai Lunas');

        $this->actingAs($admin)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Tandai Lunas');

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Tandai Lunas');

        $this->actingAs($dapur)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Tandai Lunas');
    }

    public function test_verify_button_is_hidden_after_payment_is_paid(): void
    {
        $order = $this->createOrder();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->post(route('kasir.payments.verify', $order));

        $this->actingAs($kasir)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Tandai Lunas');
    }

    public function test_order_page_shows_payment_history_after_verification(): void
    {
        $order = $this->createOrder();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->post(route('kasir.payments.verify', $order));

        $this->actingAs($kasir)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Riwayat Pembayaran')
            ->assertSee('Lunas')
            ->assertSee('Pembayaran sudah diverifikasi oleh kasir.')
            ->assertSee('Pembayaran sudah diverifikasi. Pesanan menunggu diproses oleh kasir.');
    }

    /**
     * @param  array<string, mixed>  $orderOverrides
     * @param  array<string, mixed>  $paymentOverrides
     */
    private function createOrder(array $orderOverrides = [], array $paymentOverrides = []): Order
    {
        $order = Order::create(array_merge([
            'kode_pesanan' => 'KNT-20261130-001',
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 20000,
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
