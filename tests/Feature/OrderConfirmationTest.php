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
use Tests\TestCase;

class OrderConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_receipt_details_after_creating_order(): void
    {
        $user = User::factory()->pemesan()->create(['nama_lengkap' => 'Siti Aminah']);
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga' => 10000,
            'stok' => 5,
        ]);

        $this->actingAs($user)->post('/pesanan', [
            'items' => [['menu_id' => $menu->id, 'jumlah' => 2]],
            'metode_bayar' => PaymentMethod::Midtrans->value,
            'catatan_pesanan' => 'Tanpa sambal',
        ])->assertSessionHas('success');

        $order = Order::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Nasi Goreng')
            ->assertSee('Harga saat pesan')
            ->assertSee('Rp10.000')
            ->assertSee('Rp20.000')
            ->assertSee('Tanpa sambal')
            ->assertSee('Midtrans')
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Selesaikan pembayaran Midtrans. Pesanan diproses setelah pembayaran terverifikasi otomatis.');
    }

    public function test_other_customer_gets_forbidden(): void
    {
        $owner = User::factory()->pemesan()->create();
        $other = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner);

        $this->actingAs($other)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }

    public function test_cashier_can_view_any_order(): void
    {
        $owner = User::factory()->pemesan()->create(['nama_lengkap' => 'Siti Aminah']);
        $kasir = User::factory()->kasir()->create();
        $order = $this->createOrder($owner);

        $this->actingAs($kasir)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->kode_pesanan)
            ->assertSee('Siti Aminah')
            ->assertSee('Kembali ke antrean');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner);

        $this->get(route('orders.show', $order))
            ->assertRedirect(route('login'));
    }

    public function test_unknown_order_code_returns_not_found(): void
    {
        $this->actingAs(User::factory()->pemesan()->create())
            ->get('/pesanan/KNT-20261130-999')
            ->assertNotFound();
    }

    public function test_receipt_keeps_snapshot_price_after_menu_price_change(): void
    {
        $user = User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create(['harga' => 10000, 'stok' => 5]);

        $this->actingAs($user)->post('/pesanan', [
            'items' => [['menu_id' => $menu->id, 'jumlah' => 2]],
            'metode_bayar' => PaymentMethod::Tunai->value,
            'catatan_pesanan' => null,
        ]);

        $order = Order::query()->firstOrFail();
        $menu->update(['harga' => 15000]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Rp10.000')
            ->assertDontSee('Rp15.000')
            ->assertSee('Rp20.000');
    }

    public function test_verified_payment_shows_confirmation_message(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner);
        $order->payment()->update(['status_bayar' => PaymentStatus::Lunas]);

        $this->actingAs($owner)
            ->get(route('orders.show', $order->fresh()))
            ->assertOk()
            ->assertSee('Pembayaran sudah diverifikasi oleh kasir.');
    }

    public function test_receipt_follows_english_locale(): void
    {
        $owner = User::factory()->pemesan()->create();
        $order = $this->createOrder($owner);

        $this->actingAs($owner)
            ->withSession(['locale' => 'en'])
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Order Summary')
            ->assertSee('Order Code')
            ->assertSee('Payment')
            ->assertSee('Next Step')
            ->assertSee('Price when ordered');
    }

    private function createOrder(User $owner): Order
    {
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Nasi Goreng',
            'harga' => 10000,
            'stok' => 5,
        ]);

        $order = Order::create([
            'kode_pesanan' => 'KNT-20261130-001',
            'user_id' => $owner->id,
            'kasir_id' => null,
            'nama_pemesan' => $owner->nama_lengkap,
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 20000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
            'catatan_pesanan' => null,
        ]);

        $order->items()->create([
            'menu_id' => $menu->id,
            'jumlah' => 2,
            'harga_satuan' => 10000,
            'subtotal' => 20000,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
        ]);

        $order->statusLogs()->create([
            'user_id' => $owner->id,
            'status_lama' => null,
            'status_baru' => OrderStatus::MenungguKonfirmasi,
        ]);

        return $order;
    }
}
