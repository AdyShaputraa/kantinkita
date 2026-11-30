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

class OrderOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_pemesan_gets_403_for_another_customers_order(): void
    {
        $owner = User::factory()->pemesan()->create();
        $intruder = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner, OrderStatus::Diproses);

        $this->actingAs($intruder)
            ->get(route('orders.show', $order))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->kode_pesanan);
    }

    public function test_walk_in_order_is_hidden_from_pemesan_detail_and_history(): void
    {
        $pemesan = User::factory()->pemesan()->create();
        $ownOrder = $this->createOrder($pemesan, OrderStatus::MenungguKonfirmasi);
        $walkIn = $this->createOrder(null, OrderStatus::MenungguKonfirmasi, type: OrderType::WalkIn);

        $this->actingAs($pemesan)
            ->get(route('orders.show', $walkIn))
            ->assertForbidden();

        $this->actingAs($pemesan)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($ownOrder->kode_pesanan)
            ->assertDontSee($walkIn->kode_pesanan);

        $this->actingAs(User::factory()->kasir()->create())
            ->get(route('orders.show', $walkIn))
            ->assertOk()
            ->assertSee($walkIn->kode_pesanan);
    }

    public function test_history_returns_only_authenticated_users_orders(): void
    {
        $first = User::factory()->pemesan()->create();
        $second = User::factory()->pemesan()->create();

        $firstOrder = $this->createOrder($first);
        $secondOrder = $this->createOrder($second);
        $walkIn = $this->createOrder(null, type: OrderType::WalkIn);

        $this->actingAs($first)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($firstOrder->kode_pesanan)
            ->assertDontSee($secondOrder->kode_pesanan)
            ->assertDontSee($walkIn->kode_pesanan)
            ->assertSee('dari 1 pesanan');

        $this->actingAs($second)
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee($secondOrder->kode_pesanan)
            ->assertDontSee($firstOrder->kode_pesanan)
            ->assertDontSee($walkIn->kode_pesanan);
    }

    public function test_timeline_matches_database_status_logs(): void
    {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $owner = User::factory()->pemesan()->create(['nama_lengkap' => 'Siti Aminah']);
        $kasir = User::factory()->kasir()->create(['nama_lengkap' => 'Kasir Demo']);
        $order = $this->createOrder($owner, OrderStatus::Diproses);

        $this->createLog($order, null, OrderStatus::MenungguKonfirmasi, $owner, '2026-11-30 00:00:00');
        $this->createLog($order, OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, $kasir, '2026-11-30 01:00:00');

        $logs = $order->statusLogs()->orderBy('created_at')->get();

        $this->assertCount(2, $logs);

        $response = $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeInOrder([
                $logs[0]->status_baru->label(),
                'Status awal pesanan.',
                local_time($logs[0]->created_at),
                'Siti Aminah',
                $logs[1]->status_baru->label(),
                'Dari Menunggu Konfirmasi',
                local_time($logs[1]->created_at),
                'Kasir Demo',
            ])
            ->assertDontSee('Dari Siap Diambil')
            ->assertDontSee('Dari Selesai');

        $this->assertSame(1, substr_count($response->getContent(), 'Dari '));
    }

    public function test_pemesan_and_dapur_cannot_access_cashier_filter(): void
    {
        foreach ([User::factory()->pemesan()->create(), User::factory()->dapur()->create()] as $user) {
            $this->actingAs($user)
                ->get('/kasir/orders?kode=KNT')
                ->assertForbidden();
        }

        $this->post('/logout');

        $this->get('/kasir/orders?kode=KNT')
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->kasir()->create())
            ->get('/kasir/orders?kode=KNT')
            ->assertOk();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/kasir/orders?kode=KNT')
            ->assertOk();
    }

    public function test_cashier_and_kitchen_can_view_active_order_detail(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner, OrderStatus::Diproses);

        $this->actingAs(User::factory()->kasir()->create())
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->kode_pesanan);

        $this->actingAs(User::factory()->dapur()->create())
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->kode_pesanan);

        $order->update(['status_pesanan' => OrderStatus::Selesai]);

        $this->actingAs(User::factory()->dapur()->create())
            ->get(route('orders.show', $order->fresh()))
            ->assertForbidden();
    }

    private function createOrder(
        ?User $owner,
        OrderStatus $status = OrderStatus::MenungguKonfirmasi,
        OrderType $type = OrderType::Online,
    ): Order {
        $order = Order::create([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->sequence),
            'user_id' => $owner?->id,
            'kasir_id' => null,
            'nama_pemesan' => $owner?->nama_lengkap ?? 'Rina',
            'tipe_pesanan' => $type,
            'total_harga' => 12000,
            'status_pesanan' => $status,
            'catatan_pesanan' => null,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Lunas,
            'waktu_bayar' => now(),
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
