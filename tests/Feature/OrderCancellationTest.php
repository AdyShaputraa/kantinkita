<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_cancellation_restores_stock_for_each_item_and_cancels_payment(): void
    {
        $kasir = User::factory()->kasir()->create();
        $nasi = MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng', 'harga' => 10000, 'stok' => 5]);
        $teh = MenuItem::factory()->create(['nama_menu' => 'Es Teh', 'harga' => 4000, 'stok' => 10]);

        $order = $this->createOrder([
            ['menu' => $nasi, 'quantity' => 2],
            ['menu' => $teh, 'quantity' => 3],
        ]);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(OrderStatus::Dibatalkan, $order->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(7, $nasi->fresh()->stok);
        $this->assertSame(13, $teh->fresh()->stok);

        $log = $order->statusLogs()->sole();

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $log->status_lama);
        $this->assertSame(OrderStatus::Dibatalkan, $log->status_baru);
        $this->assertSame($kasir->id, $log->user_id);
        $this->assertNotNull($log->created_at);
    }

    public function test_cancelling_paid_pending_order_marks_payment_cancelled(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['stok' => 5]);
        $order = $this->createOrder(
            [['menu' => $menu, 'quantity' => 2]],
            paymentStatus: PaymentStatus::Lunas,
        );

        $this->actingAs($kasir)
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
        $this->assertSame(7, $menu->fresh()->stok);
    }

    public function test_second_cancellation_is_rejected_and_does_not_restock_again(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['stok' => 5]);
        $order = $this->createOrder([['menu' => $menu, 'quantity' => 2]]);

        $this->actingAs($kasir)
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'));

        $this->assertSame(7, $menu->fresh()->stok);

        $this->actingAs($kasir)
            ->from(route('kasir.orders.index'))
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'))
            ->assertSessionHasErrors('status');

        $this->assertSame(7, $menu->fresh()->stok);
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(1, $order->statusLogs()->count());
    }

    public function test_orders_that_are_not_pending_cannot_be_cancelled(): void
    {
        $kasir = User::factory()->kasir()->create();

        foreach ([OrderStatus::Diproses, OrderStatus::SiapDiambil, OrderStatus::Selesai, OrderStatus::Dibatalkan] as $status) {
            $menu = MenuItem::factory()->create(['stok' => 5]);
            $order = $this->createOrder(
                [['menu' => $menu, 'quantity' => 2]],
                $status,
                PaymentStatus::Lunas,
            );

            $this->actingAs($kasir)
                ->from(route('kasir.orders.index'))
                ->post(route('kasir.orders.cancel', $order))
                ->assertRedirect(route('kasir.orders.index'))
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $order->fresh()->status_pesanan);
            $this->assertSame(5, $menu->fresh()->stok);
            $this->assertSame(0, $order->statusLogs()->count());
        }
    }

    public function test_restoration_failure_rolls_back_order_payment_and_stock(): void
    {
        $kasir = User::factory()->kasir()->create();
        $first = MenuItem::factory()->create(['stok' => 5]);
        $second = MenuItem::factory()->create(['stok' => 4294967295]);

        $order = $this->createOrder([
            ['menu' => $first, 'quantity' => 2],
            ['menu' => $second, 'quantity' => 2],
        ]);

        try {
            app(OrderService::class)->transition($order, OrderStatus::Dibatalkan, $kasir);

            $this->fail('Restorasi stok seharusnya gagal dan transaksi di-rollback.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('out of range', strtolower($exception->getMessage()));
        }

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertSame(PaymentStatus::Menunggu, $order->payment()->sole()->status_bayar);
        $this->assertSame(5, $first->fresh()->stok);
        $this->assertSame(4294967295, $second->fresh()->stok);
        $this->assertSame(0, $order->statusLogs()->count());
    }

    public function test_only_cashier_and_admin_can_cancel(): void
    {
        $owner = User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create(['stok' => 5]);
        $order = $this->createOrder([['menu' => $menu, 'quantity' => 2]], owner: $owner);

        $this->actingAs(User::factory()->pemesan()->create())
            ->post(route('kasir.orders.cancel', $order))
            ->assertForbidden();

        $this->actingAs(User::factory()->dapur()->create())
            ->post(route('kasir.orders.cancel', $order))
            ->assertForbidden();

        $this->post('/logout');

        $this->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('login'));

        $this->assertSame(OrderStatus::MenungguKonfirmasi, $order->fresh()->status_pesanan);
        $this->assertSame(5, $menu->fresh()->stok);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('kasir.orders.cancel', $order))
            ->assertRedirect(route('kasir.orders.index'));

        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status_pesanan);
        $this->assertSame(7, $menu->fresh()->stok);
    }

    /**
     * @param  array<int, array{menu: MenuItem, quantity: int}>  $lines
     */
    private function createOrder(
        array $lines,
        OrderStatus $status = OrderStatus::MenungguKonfirmasi,
        PaymentStatus $paymentStatus = PaymentStatus::Menunggu,
        ?User $owner = null,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => ($owner ?? User::factory()->pemesan()->create())->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 32000,
            'status_pesanan' => $status,
            'catatan_pesanan' => null,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas ? now() : null,
        ]);

        foreach ($lines as $line) {
            $order->items()->create([
                'menu_id' => $line['menu']->id,
                'jumlah' => $line['quantity'],
                'harga_satuan' => $line['menu']->harga,
                'subtotal' => bcmul((string) $line['menu']->harga, (string) $line['quantity'], 2),
            ]);
        }

        return $order;
    }
}
