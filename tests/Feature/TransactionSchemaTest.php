<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionSchemaTest extends TestCase
{
    use RefreshDatabase;

    private int $orderSequence = 0;

    public function test_transaction_tables_have_expected_columns(): void
    {
        $tables = [
            'orders' => [
                'id', 'kode_pesanan', 'user_id', 'kasir_id', 'nama_pemesan',
                'tipe_pesanan', 'total_harga', 'status_pesanan', 'catatan_pesanan',
                'created_at', 'updated_at',
            ],
            'order_items' => [
                'id', 'order_id', 'menu_id', 'jumlah', 'harga_satuan', 'subtotal',
                'created_at', 'updated_at',
            ],
            'payments' => [
                'id', 'order_id', 'metode_bayar', 'status_bayar', 'waktu_bayar',
                'midtrans_order_id', 'midtrans_transaction_id', 'midtrans_payment_type',
                'midtrans_transaction_status', 'midtrans_fraud_status', 'midtrans_status_code',
                'snap_token', 'snap_redirect_url', 'snap_expires_at',
                'created_at', 'updated_at',
            ],
            'order_status_logs' => [
                'id', 'order_id', 'user_id', 'actor_type', 'status_lama', 'status_baru', 'created_at',
            ],
            'payment_events' => [
                'id', 'payment_id', 'source', 'event', 'transaction_status',
                'status_code', 'gross_amount', 'signature_valid', 'payload', 'created_at',
            ],
        ];

        foreach ($tables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada.");

            foreach ($columns as $column) {
                $this->assertTrue(
                    Schema::hasColumn($table, $column),
                    "Kolom {$table}.{$column} tidak ada.",
                );
            }
        }

        $this->assertFalse(Schema::hasColumn('order_status_logs', 'updated_at'));
    }

    public function test_transaction_indexes_match_design(): void
    {
        $expected = [
            'orders' => [
                'orders_kode_pesanan_unique',
                'orders_user_id_created_at_index',
                'orders_status_pesanan_created_at_index',
                'orders_created_at_index',
                'orders_kasir_id_index',
            ],
            'order_items' => [
                'order_items_order_id_menu_id_unique',
                'order_items_menu_id_index',
            ],
            'payments' => [
                'payments_order_id_unique',
                'payments_midtrans_order_id_unique',
                'payments_midtrans_transaction_id_index',
                'payments_metode_bayar_status_bayar_index',
            ],
            'order_status_logs' => [
                'order_status_logs_order_id_created_at_index',
                'order_status_logs_user_id_index',
            ],
            'payment_events' => [
                'payment_events_payment_id_created_at_index',
            ],
        ];

        foreach ($expected as $table => $names) {
            $indexes = collect(Schema::getIndexes($table))->pluck('name');

            foreach ($names as $name) {
                $this->assertContains($name, $indexes, "Index {$name} tidak ada pada {$table}.");
            }
        }
    }

    public function test_money_columns_use_decimal_not_float(): void
    {
        $orders = collect(Schema::getColumns('orders'))->keyBy('name');
        $items = collect(Schema::getColumns('order_items'))->keyBy('name');

        $this->assertSame('decimal', $orders['total_harga']['type_name']);
        $this->assertStringStartsWith('decimal(12,2)', $orders['total_harga']['type']);
        $this->assertStringContainsString('unsigned', $orders['total_harga']['type']);

        $this->assertSame('decimal', $items['harga_satuan']['type_name']);
        $this->assertStringStartsWith('decimal(10,2)', $items['harga_satuan']['type']);
        $this->assertStringContainsString('unsigned', $items['harga_satuan']['type']);

        $this->assertSame('decimal', $items['subtotal']['type_name']);
        $this->assertStringStartsWith('decimal(12,2)', $items['subtotal']['type']);
        $this->assertStringContainsString('unsigned', $items['subtotal']['type']);
    }

    public function test_orders_accept_null_user_for_walk_in(): void
    {
        $orderId = $this->createOrder([
            'user_id' => null,
            'kasir_id' => null,
            'tipe_pesanan' => 'walk_in',
        ]);

        $order = DB::table('orders')->where('id', $orderId)->first();

        $this->assertNotNull($order);
        $this->assertNull($order->user_id);
        $this->assertNull($order->kasir_id);
    }

    public function test_kode_pesanan_is_unique(): void
    {
        $this->createOrder(['kode_pesanan' => 'KNT-20261130-001']);

        $this->expectException(QueryException::class);

        $this->createOrder(['kode_pesanan' => 'KNT-20261130-001']);
    }

    public function test_payment_order_id_is_unique(): void
    {
        $orderId = $this->createOrder();
        $this->createPayment($orderId);

        $this->expectException(QueryException::class);

        $this->createPayment($orderId);
    }

    public function test_order_items_are_unique_per_order_and_menu(): void
    {
        $orderId = $this->createOrder();
        $menu = MenuItem::factory()->create();
        $this->createOrderItem($orderId, $menu->id);

        $this->expectException(QueryException::class);

        $this->createOrderItem($orderId, $menu->id);
    }

    public function test_order_item_jumlah_must_be_positive(): void
    {
        $orderId = $this->createOrder();
        $menu = MenuItem::factory()->create();

        $this->expectException(QueryException::class);

        $this->createOrderItem($orderId, $menu->id, [
            'jumlah' => 0,
            'subtotal' => 0,
        ]);
    }

    public function test_deleting_order_cascades_to_items_payment_and_logs(): void
    {
        $user = User::factory()->create();
        $orderId = $this->createOrder(['user_id' => $user->id]);
        $menu = MenuItem::factory()->create();

        $this->createOrderItem($orderId, $menu->id);
        $this->createPayment($orderId);
        $this->createStatusLog($orderId, $user->id);

        DB::table('orders')->where('id', $orderId)->delete();

        $this->assertSame(0, DB::table('order_items')->where('order_id', $orderId)->count());
        $this->assertSame(0, DB::table('payments')->where('order_id', $orderId)->count());
        $this->assertSame(0, DB::table('order_status_logs')->where('order_id', $orderId)->count());
    }

    public function test_deleting_menu_used_by_order_item_is_restricted(): void
    {
        $orderId = $this->createOrder();
        $menu = MenuItem::factory()->create();
        $this->createOrderItem($orderId, $menu->id);

        $this->expectException(QueryException::class);

        DB::table('menu_items')->where('id', $menu->id)->delete();
    }

    public function test_deleting_order_user_sets_null(): void
    {
        $user = User::factory()->create();
        $orderId = $this->createOrder([
            'user_id' => $user->id,
            'kasir_id' => $user->id,
        ]);

        DB::table('users')->where('id', $user->id)->delete();

        $order = DB::table('orders')->where('id', $orderId)->first();

        $this->assertNull($order->user_id);
        $this->assertNull($order->kasir_id);
    }

    public function test_deleting_user_with_status_log_is_restricted(): void
    {
        $user = User::factory()->create();
        $orderId = $this->createOrder(['user_id' => $user->id]);
        $this->createStatusLog($orderId, $user->id);

        $this->expectException(QueryException::class);

        DB::table('users')->where('id', $user->id)->delete();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrder(array $overrides = []): int
    {
        return DB::table('orders')->insertGetId(array_merge([
            'kode_pesanan' => sprintf('KNT-20261130-%03d', ++$this->orderSequence),
            'user_id' => null,
            'kasir_id' => null,
            'nama_pemesan' => 'Rina',
            'tipe_pesanan' => 'walk_in',
            'total_harga' => 25000,
            'status_pesanan' => 'menunggu_konfirmasi',
            'catatan_pesanan' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createOrderItem(int $orderId, int $menuId, array $overrides = []): void
    {
        DB::table('order_items')->insert(array_merge([
            'order_id' => $orderId,
            'menu_id' => $menuId,
            'jumlah' => 2,
            'harga_satuan' => 10000,
            'subtotal' => 20000,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPayment(int $orderId, array $overrides = []): void
    {
        DB::table('payments')->insert(array_merge([
            'order_id' => $orderId,
            'metode_bayar' => 'tunai',
            'status_bayar' => 'menunggu',
            'waktu_bayar' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createStatusLog(int $orderId, int $userId, array $overrides = []): void
    {
        DB::table('order_status_logs')->insert(array_merge([
            'order_id' => $orderId,
            'user_id' => $userId,
            'status_lama' => null,
            'status_baru' => 'menunggu_konfirmasi',
            'created_at' => now(),
        ], $overrides));
    }
}
