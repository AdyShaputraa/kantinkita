<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_code_search_is_partial_and_case_insensitive(): void
    {
        $first = $this->createOrder('KNT-20261130-001');
        $second = $this->createOrder('KNT-20261130-002');

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?kode=knt-20261130-001')
            ->assertOk()
            ->assertSee($first->kode_pesanan)
            ->assertDontSee($second->kode_pesanan);
    }

    public function test_order_and_payment_status_filters_can_be_combined(): void
    {
        $match = $this->createOrder('KNT-20261130-001', OrderStatus::Diproses, PaymentStatus::Lunas);
        $unpaid = $this->createOrder('KNT-20261130-002', OrderStatus::Diproses, PaymentStatus::Menunggu);
        $pending = $this->createOrder('KNT-20261130-003', OrderStatus::MenungguKonfirmasi, PaymentStatus::Lunas);
        $completed = $this->createOrder('KNT-20261130-004', OrderStatus::Selesai, PaymentStatus::Lunas);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?status_pesanan=diproses&status_bayar=lunas')
            ->assertOk()
            ->assertSee($match->kode_pesanan)
            ->assertDontSee($unpaid->kode_pesanan)
            ->assertDontSee($pending->kode_pesanan)
            ->assertDontSee($completed->kode_pesanan);
    }

    public function test_end_date_before_start_date_shows_validation_error(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->from('/kasir/orders')
            ->get('/kasir/orders?tanggal_mulai=2026-11-30&tanggal_akhir=2026-11-29')
            ->assertRedirect('/kasir/orders')
            ->assertSessionHasErrors(['tanggal_akhir' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal mulai.']);
    }

    public function test_filters_are_preserved_in_pagination(): void
    {
        $orders = collect(range(1, 16))
            ->map(fn (int $index): Order => $this->createOrder(
                sprintf('KNT-20261130-%03d', $index),
                OrderStatus::Diproses,
                PaymentStatus::Lunas,
            ));

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?kode=KNT-20261130-&status_pesanan=diproses&status_bayar=lunas')
            ->assertOk()
            ->assertSee($orders[0]->kode_pesanan)
            ->assertSee($orders[14]->kode_pesanan)
            ->assertDontSee($orders[15]->kode_pesanan)
            ->assertSee('kode=KNT-20261130-', false)
            ->assertSee('status_pesanan=diproses', false)
            ->assertSee('status_bayar=lunas', false)
            ->assertSee('page=2', false);

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?kode=KNT-20261130-&status_pesanan=diproses&status_bayar=lunas&page=2')
            ->assertOk()
            ->assertSee($orders[15]->kode_pesanan)
            ->assertDontSee($orders[0]->kode_pesanan);
    }

    public function test_date_range_uses_jakarta_day_boundaries(): void
    {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $inside = $this->createOrder(
            'KNT-20261129-001',
            createdAt: Carbon::parse('2026-11-29 17:30:00', 'UTC'),
        );
        $outside = $this->createOrder(
            'KNT-20261129-002',
            createdAt: Carbon::parse('2026-11-29 16:30:00', 'UTC'),
        );

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?tanggal_mulai=2026-11-30&tanggal_akhir=2026-11-30')
            ->assertOk()
            ->assertSee($inside->kode_pesanan)
            ->assertDontSee($outside->kode_pesanan);
    }

    public function test_empty_filtered_state_offers_reset(): void
    {
        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?kode=tidak-ada')
            ->assertOk()
            ->assertSee('Cari kode')
            ->assertSee('Tanggal mulai')
            ->assertSee('Tanggal akhir')
            ->assertSee('Status pesanan')
            ->assertSee('Status bayar')
            ->assertSee('Pesanan tidak ditemukan')
            ->assertSee('Ubah filter atau reset untuk melihat pesanan lain.')
            ->assertSee(route('kasir.orders.index'), false)
            ->assertDontSee('Belum ada pesanan aktif hari ini');
    }

    private function createOrder(
        string $code,
        OrderStatus $status = OrderStatus::MenungguKonfirmasi,
        PaymentStatus $paymentStatus = PaymentStatus::Menunggu,
        ?Carbon $createdAt = null,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => $code,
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

        if ($createdAt instanceof Carbon) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order;
    }
}
