<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NfrDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_create_table_exposes_database_level_constraints(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('SHOW CREATE TABLE hanya berlaku untuk MySQL/MariaDB.');
        }

        $menuItems = $this->showCreateTable('menu_items');
        $this->assertMatchesRegularExpression('/`harga`\s+decimal\(10,2\)\s+unsigned/i', $menuItems);
        $this->assertMatchesRegularExpression('/`stok`\s+int(\(\d+\))?\s+unsigned/i', $menuItems);

        $orderItems = $this->showCreateTable('order_items');
        $this->assertStringContainsString('chk_order_items_jumlah_positive', $orderItems);
        $this->assertMatchesRegularExpression('/CHECK\s*\(+\s*`jumlah`\s*>\s*0\s*\)+/i', $orderItems);

        $users = $this->showCreateTable('users');
        $this->assertStringContainsString('users_username_unique', $users);

        $orders = $this->showCreateTable('orders');
        $this->assertStringContainsString('orders_kode_pesanan_unique', $orders);
        $this->assertStringContainsString('orders_user_id_foreign', $orders);
        $this->assertStringContainsString('orders_kasir_id_foreign', $orders);

        $payments = $this->showCreateTable('payments');
        $this->assertStringContainsString('payments_order_id_unique', $payments);
        $this->assertStringContainsString('payments_order_id_foreign', $payments);

        $statusLogs = $this->showCreateTable('order_status_logs');
        $this->assertStringContainsString('order_status_logs_order_id_foreign', $statusLogs);
        $this->assertStringContainsString('order_status_logs_user_id_foreign', $statusLogs);

        $paymentEvents = $this->showCreateTable('payment_events');
        $this->assertStringContainsString('payment_events_payment_id_foreign', $paymentEvents);
    }

    public function test_negative_menu_price_and_stock_are_rejected_by_unsigned_columns(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Uji unsigned hanya berlaku untuk MySQL/MariaDB.');
        }

        $this->withStrictMode(function (): void {
            $this->assertQueryFails(fn () => DB::table('menu_items')->insert(
                $this->menuRow(['nama_menu' => 'Harga Negatif NFR', 'harga' => -1]),
            ));

            $this->assertQueryFails(fn () => DB::table('menu_items')->insert(
                $this->menuRow(['nama_menu' => 'Stok Negatif NFR', 'stok' => -1]),
            ));
        });
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'nfr-duplikat']);

        $this->expectException(QueryException::class);

        User::factory()->create(['username' => 'nfr-duplikat']);
    }

    private function showCreateTable(string $table): string
    {
        $row = (array) DB::selectOne('SHOW CREATE TABLE `'.$table.'`');

        return (string) ($row['Create Table'] ?? '');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function menuRow(array $overrides = []): array
    {
        return array_merge([
            'nama_menu' => 'Menu NFR',
            'kategori' => 'makanan_utama',
            'harga' => 10000,
            'stok' => 10,
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }

    private function withStrictMode(callable $callback): void
    {
        $row = (array) DB::selectOne('SELECT @@SESSION.sql_mode AS mode');
        $original = (string) ($row['mode'] ?? '');

        DB::statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

        try {
            $callback();
        } finally {
            DB::statement("SET SESSION sql_mode = '".str_replace("'", "''", $original)."'");
        }
    }

    private function assertQueryFails(callable $callback): void
    {
        try {
            $callback();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Query seharusnya ditolak oleh constraint database.');
    }
}
