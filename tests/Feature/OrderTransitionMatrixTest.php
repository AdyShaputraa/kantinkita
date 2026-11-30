<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderTransitionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_transition_matrix_matches_allowed_pairs_and_writes_one_log(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                $order = $this->createOrder($from);
                $expected = $from->canTransitionTo($to);

                try {
                    app(OrderService::class)->transition($order, $to, $kasir);
                } catch (ValidationException $exception) {
                    $this->assertFalse(
                        $expected,
                        "Transisi {$from->value} -> {$to->value} seharusnya diterima."
                    );
                    $this->assertSame($from, $order->fresh()->status_pesanan);
                    $this->assertSame(0, $order->statusLogs()->count());

                    continue;
                }

                $this->assertTrue(
                    $expected,
                    "Transisi {$from->value} -> {$to->value} seharusnya ditolak."
                );
                $this->assertSame($to, $order->fresh()->status_pesanan);
                $this->assertSame(1, $order->statusLogs()->count());

                $log = $order->statusLogs()->sole();

                $this->assertSame($from, $log->status_lama);
                $this->assertSame($to, $log->status_baru);
                $this->assertSame($kasir->id, $log->user_id);
                $this->assertNotNull($log->created_at);
            }
        }
    }

    public function test_processing_without_paid_payment_is_rejected_without_log(): void
    {
        $order = $this->createOrder(OrderStatus::MenungguKonfirmasi, PaymentStatus::Menunggu);
        $kasir = User::factory()->kasir()->create();

        try {
            app(OrderService::class)->transition($order, OrderStatus::Diproses, $kasir);

            $this->fail('Transisi ke Diproses seharusnya ditolak saat pembayaran belum lunas.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('lunas', $exception->getMessage());
        }

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_wrong_roles_get_403_for_every_order_mutation_endpoint(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $dapur = User::factory()->dapur()->create();

        $verify = $this->createOrder(OrderStatus::MenungguKonfirmasi, PaymentStatus::Menunggu);
        $process = $this->createOrder(OrderStatus::MenungguKonfirmasi);
        $ready = $this->createOrder(OrderStatus::Diproses);
        $complete = $this->createOrder(OrderStatus::SiapDiambil);
        $cancel = $this->createOrder(OrderStatus::MenungguKonfirmasi);
        $kitchenReady = $this->createOrder(OrderStatus::Diproses);

        $cases = [
            [route('kasir.payments.verify', $verify), [$pemesan, $dapur]],
            [route('kasir.orders.process', $process), [$pemesan, $dapur]],
            [route('kasir.orders.ready', $ready), [$pemesan, $dapur]],
            [route('kasir.orders.complete', $complete), [$pemesan, $dapur]],
            [route('kasir.orders.cancel', $cancel), [$pemesan, $dapur]],
            [route('dapur.orders.ready', $kitchenReady), [$pemesan, User::factory()->kasir()->create()]],
        ];

        foreach ($cases as [$url, $roles]) {
            foreach ($roles as $role) {
                $this->actingAs($role)
                    ->post($url)
                    ->assertForbidden();
            }
        }

        $this->assertSame(0, OrderStatusLog::query()->count());
        $this->assertSame(PaymentStatus::Menunggu, $verify->payment()->sole()->status_bayar);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $process->fresh()->status_pesanan);
        $this->assertSame(OrderStatus::Diproses, $ready->fresh()->status_pesanan);
        $this->assertSame(OrderStatus::SiapDiambil, $complete->fresh()->status_pesanan);
        $this->assertSame(OrderStatus::MenungguKonfirmasi, $cancel->fresh()->status_pesanan);
        $this->assertSame(OrderStatus::Diproses, $kitchenReady->fresh()->status_pesanan);
    }

    public function test_guest_is_redirected_for_every_order_mutation_endpoint(): void
    {
        $order = $this->createOrder(OrderStatus::MenungguKonfirmasi);

        $urls = [
            route('kasir.payments.verify', $order),
            route('kasir.orders.process', $order),
            route('kasir.orders.ready', $order),
            route('kasir.orders.complete', $order),
            route('kasir.orders.cancel', $order),
            route('dapur.orders.ready', $order),
        ];

        foreach ($urls as $url) {
            $this->post($url)->assertRedirect(route('login'));
        }
    }

    private function createOrder(
        OrderStatus $status,
        PaymentStatus $paymentStatus = PaymentStatus::Lunas,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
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

        return $order;
    }
}
