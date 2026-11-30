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

class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_customer_sees_only_their_own_orders_newest_first(): void
    {
        $owner = User::factory()->pemesan()->create();
        $other = User::factory()->pemesan()->create();

        $older = $this->createOrder($owner, createdAt: now()->subHour());
        $newer = $this->createOrder($owner, createdAt: now()->subMinutes(5));
        $otherOrder = $this->createOrder($other);
        $walkIn = $this->createOrder(null, type: OrderType::WalkIn);

        $response = $this->actingAs($owner)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($older->kode_pesanan)
            ->assertSee($newer->kode_pesanan)
            ->assertDontSee($otherOrder->kode_pesanan)
            ->assertDontSee($walkIn->kode_pesanan);

        $html = $response->getContent();

        $this->assertLessThan(
            strpos($html, $older->kode_pesanan),
            strpos($html, $newer->kode_pesanan),
            'Pesanan terbaru harus tampil lebih dulu.'
        );

        $this->actingAs($other)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($otherOrder->kode_pesanan)
            ->assertDontSee($older->kode_pesanan)
            ->assertDontSee($newer->kode_pesanan);
    }

    public function test_order_card_shows_status_total_items_and_payment(): void
    {
        $owner = User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create(['nama_menu' => 'Nasi Goreng', 'harga' => 10000]);
        $order = $this->createOrder(
            $owner,
            OrderStatus::Diproses,
            PaymentStatus::Lunas,
            [['menu' => $menu, 'quantity' => 2, 'subtotal' => 20000]],
            'Tanpa sambal',
        );

        $this->actingAs($owner)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Nasi Goreng')
            ->assertSee('2x')
            ->assertSee('Rp20.000')
            ->assertSee('Lunas')
            ->assertSee('Diproses')
            ->assertSee('Tanpa sambal')
            ->assertSee('Progres pesanan')
            ->assertSee('Menunggu')
            ->assertSee('Siap Diambil')
            ->assertSee('Selesai')
            ->assertSee('aria-current="step"', false)
            ->assertSee(route('orders.show', $order));
    }

    public function test_cancelled_order_shows_cancellation_state(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder(
            $owner,
            OrderStatus::Dibatalkan,
            PaymentStatus::Dibatalkan,
        );

        $this->actingAs($owner)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Pesanan dibatalkan')
            ->assertSee('Dibatalkan')
            ->assertDontSee('Progres pesanan');
    }

    public function test_empty_state_appears_for_customer_without_orders(): void
    {
        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee('Belum ada pesanan')
            ->assertSee('Pesanan yang Anda buat akan muncul di sini.')
            ->assertSee('Buka Katalog');
    }

    public function test_history_paginates_ten_orders_per_page(): void
    {
        $owner = User::factory()->pemesan()->create();

        $orders = collect(range(1, 12))
            ->map(fn (int $index): Order => $this->createOrder(
                $owner,
                createdAt: now()->subMinutes(30 - $index),
            ));

        $firstPage = $this->actingAs($owner)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($orders[11]->kode_pesanan)
            ->assertDontSee($orders[0]->kode_pesanan);

        $this->assertStringContainsString('page=2', $firstPage->getContent());

        $this->actingAs($owner)
            ->get('/pesanan-saya?page=2')
            ->assertOk()
            ->assertSee($orders[0]->kode_pesanan)
            ->assertSee($orders[1]->kode_pesanan)
            ->assertDontSee($orders[11]->kode_pesanan);
    }

    public function test_cashier_dapur_and_guest_cannot_open_history(): void
    {
        foreach ([User::factory()->kasir()->create(), User::factory()->dapur()->create()] as $user) {
            $this->actingAs($user)
                ->get('/pesanan-saya')
                ->assertForbidden();
        }

        $this->post('/logout');

        $this->get('/pesanan-saya')
            ->assertRedirect(route('login'));
    }

    /**
     * @param  array<int, array{menu: MenuItem, quantity: int, subtotal: int}>  $items
     */
    private function createOrder(
        ?User $owner,
        OrderStatus $status = OrderStatus::MenungguKonfirmasi,
        PaymentStatus $paymentStatus = PaymentStatus::Menunggu,
        array $items = [],
        ?string $notes = null,
        ?Carbon $createdAt = null,
        OrderType $type = OrderType::Online,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => $owner?->id,
            'kasir_id' => null,
            'nama_pemesan' => $owner?->nama_lengkap ?? 'Rina',
            'tipe_pesanan' => $type,
            'total_harga' => collect($items)->sum('subtotal'),
            'status_pesanan' => $status,
            'catatan_pesanan' => $notes,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas ? now() : null,
        ]);

        foreach ($items as $item) {
            $order->items()->create([
                'menu_id' => $item['menu']->id,
                'jumlah' => $item['quantity'],
                'harga_satuan' => $item['menu']->harga,
                'subtotal' => $item['subtotal'],
            ]);
        }

        if ($createdAt instanceof Carbon) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order;
    }
}
