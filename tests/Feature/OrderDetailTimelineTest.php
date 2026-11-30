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

class OrderDetailTimelineTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_timeline_lists_all_transitions_in_order_with_jakarta_time_and_actors(): void
    {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $owner = User::factory()->pemesan()->create(['nama_lengkap' => 'Siti Aminah']);
        $kasir = User::factory()->kasir()->create(['nama_lengkap' => 'Kasir Demo']);
        $dapur = User::factory()->dapur()->create(['nama_lengkap' => 'Dapur Demo']);

        $order = $this->createOrder($owner, OrderStatus::Selesai);

        $this->createLog($order, null, OrderStatus::MenungguKonfirmasi, $owner, '2026-11-30 00:00:00');
        $this->createLog($order, OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, $kasir, '2026-11-30 01:00:00');
        $this->createLog($order, OrderStatus::Diproses, OrderStatus::SiapDiambil, $dapur, '2026-11-30 02:00:00');
        $this->createLog($order, OrderStatus::SiapDiambil, OrderStatus::Selesai, $kasir, '2026-11-30 03:00:00');

        $response = $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Status awal pesanan.')
            ->assertSee('Dari Menunggu Konfirmasi')
            ->assertSee('Dari Diproses')
            ->assertSee('Dari Siap Diambil')
            ->assertSee('30 Nov 2026, 07:00')
            ->assertSee('30 Nov 2026, 08:00')
            ->assertSee('30 Nov 2026, 09:00')
            ->assertSee('30 Nov 2026, 10:00')
            ->assertSee('Kasir Demo')
            ->assertSee('Dapur Demo');

        $html = $response->getContent();

        $this->assertLessThan(
            strpos($html, 'Dari Menunggu Konfirmasi'),
            strpos($html, 'Status awal pesanan.'),
            'Log awal harus tampil lebih dulu.'
        );
        $this->assertLessThan(
            strpos($html, 'Dari Diproses'),
            strpos($html, 'Dari Menunggu Konfirmasi'),
            'Transisi ke Diproses harus tampil setelah log awal.'
        );
        $this->assertLessThan(
            strpos($html, 'Dari Siap Diambil'),
            strpos($html, 'Dari Diproses'),
            'Transisi ke Siap Diambil harus tampil setelah Diproses.'
        );
    }

    public function test_cancelled_order_is_displayed_differently_from_completed(): void
    {
        $owner = User::factory()->pemesan()->create();
        $kasir = User::factory()->kasir()->create();

        $cancelled = $this->createOrder($owner, OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan);
        $this->createLog($cancelled, OrderStatus::MenungguKonfirmasi, OrderStatus::Dibatalkan, $kasir, '2026-11-30 00:00:00');

        $this->actingAs($owner)
            ->get(route('orders.show', $cancelled))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertSee('Pesanan ini dibatalkan. Stok sudah dikembalikan dan pembayaran tidak dilanjutkan.')
            ->assertDontSee('Pesanan sudah selesai. Terima kasih.');

        $completed = $this->createOrder($owner, OrderStatus::Selesai);
        $this->createLog($completed, OrderStatus::SiapDiambil, OrderStatus::Selesai, $kasir, '2026-11-30 01:00:00');

        $this->actingAs($owner)
            ->get(route('orders.show', $completed))
            ->assertOk()
            ->assertSee('Pesanan sudah selesai. Terima kasih.')
            ->assertDontSee('Pesanan ini dibatalkan. Stok sudah dikembalikan dan pembayaran tidak dilanjutkan.');
    }

    public function test_item_prices_use_snapshot_and_cross_owner_access_is_forbidden(): void
    {
        $owner = User::factory()->pemesan()->create();
        $other = User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng', 'harga' => 10000, 'stok' => 5]);

        $order = $this->createOrder($owner, OrderStatus::SiapDiambil);

        $order->items()->create([
            'menu_id' => $menu->id,
            'jumlah' => 2,
            'harga_satuan' => 10000,
            'subtotal' => 20000,
        ]);

        $order->update(['total_harga' => 20000]);
        $menu->update(['harga' => 15000]);

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Nasi Goreng')
            ->assertSee('Rp10.000')
            ->assertSee('Rp20.000')
            ->assertDontSee('Rp15.000')
            ->assertDontSee('Rp30.000');

        $this->actingAs($other)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }

    private function createOrder(
        User $owner,
        OrderStatus $status,
        PaymentStatus $paymentStatus = PaymentStatus::Lunas,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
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

        return $order;
    }

    private function createLog(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        User $actor,
        string $createdAt,
    ): void {
        $log = $order->statusLogs()->create([
            'user_id' => $actor->id,
            'status_lama' => $from,
            'status_baru' => $to,
        ]);

        $log->forceFill(['created_at' => Carbon::parse($createdAt, 'UTC')])->save();
    }
}
