<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NfrConcurrencyTest extends TestCase
{
    /**
     * Worker berjalan di proses terpisah dan memakai koneksi PDO sendiri.
     * DatabaseMigrations dipakai agar data uji sudah commit dan terlihat
     * oleh seluruh worker; transaksi RefreshDatabase tidak terlihat lintas proses.
     */
    use DatabaseMigrations;

    private const WORKERS = 20;

    public function test_twenty_parallel_orders_do_not_oversell_the_last_stock(): void
    {
        $user = User::factory()->pemesan()->create();
        $menu = MenuItem::factory()->create([
            'nama_menu' => 'Menu Stok Terakhir NFR',
            'harga' => 12000,
            'stok' => 1,
        ]);

        $directory = storage_path('framework/testing/nfr-order-race-'.Str::uuid());
        File::ensureDirectoryExists($directory);

        $payloads = [];

        foreach (range(1, self::WORKERS) as $worker) {
            $payloads[$worker] = [
                'user_id' => $user->id,
                'menu_id' => $menu->id,
                'ready' => $directory.'/ready-'.$worker,
                'go' => $directory.'/go',
                'result' => $directory.'/result-'.$worker.'.json',
            ];
        }

        $processes = [];

        try {
            foreach ($payloads as $payload) {
                $processes[] = Process::path(base_path())
                    ->env($this->databaseEnvironment())
                    ->timeout(120)
                    ->start([
                        PHP_BINARY,
                        base_path('tests/Fixtures/order-race-worker.php'),
                        base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)),
                    ]);
            }

            $this->waitUntilReady(
                array_map(fn (array $payload): string => $payload['ready'], $payloads),
                $processes,
            );

            file_put_contents($payloads[1]['go'], '1');

            foreach ($processes as $process) {
                $process->wait();
            }

            $results = collect($payloads)
                ->map(fn (array $payload): array => $this->readResult($payload['result']))
                ->values();

            $successful = $results->where('status', 'success');
            $failed = $results->where('status', 'failed');

            $this->assertCount(1, $successful, 'Tepat satu pesanan harus berhasil.');
            $this->assertCount(self::WORKERS - 1, $failed, 'Pesanan lain harus ditolak.');
            $this->assertTrue(
                $failed->every(fn (array $result): bool => ($result['class'] ?? null) === ValidationException::class),
                'Seluruh penolakan harus berupa ValidationException.',
            );
            $this->assertTrue(
                $failed->every(fn (array $result): bool => str_contains((string) ($result['message'] ?? ''), 'Stok')),
                'Pesan penolakan harus menyebut stok tidak mencukupi.',
            );

            $this->assertSame(0, $menu->fresh()?->stok, 'Stok akhir harus 0.');
            $this->assertSame(
                0,
                DB::table('menu_items')->where('stok', '<', 0)->count(),
                'Tidak boleh ada stok negatif.',
            );
            $this->assertSame(
                0,
                DB::table('order_items')->where('jumlah', '<=', 0)->count(),
                'Tidak boleh ada jumlah item nol atau negatif.',
            );

            $this->assertSame(1, Order::query()->count());
            $this->assertSame(1, OrderItem::query()->count());
            $this->assertSame(1, Payment::query()->count());
            $this->assertSame(1, OrderStatusLog::query()->count());

            $order = Order::query()->sole();
            $item = $order->items()->sole();

            $this->assertSame($menu->id, $item->menu_id);
            $this->assertSame(1, $item->jumlah);
            $this->assertSame('12000.00', $item->harga_satuan);
            $this->assertSame('12000.00', $order->total_harga);
            $this->assertSame(PaymentStatus::Menunggu, $order->payment?->status_bayar);
            $this->assertSame($successful->first()['kode'], $order->kode_pesanan);
        } finally {
            foreach ($processes as $process) {
                if ($process->running()) {
                    $process->stop(2);
                }
            }

            File::deleteDirectory($directory);
        }
    }

    /**
     * @param  array<int, string>  $readyFiles
     * @param  array<int, InvokedProcess>  $processes
     */
    private function waitUntilReady(array $readyFiles, array $processes): void
    {
        $deadline = microtime(true) + 60;

        while (microtime(true) < $deadline) {
            if (collect($readyFiles)->every(fn (string $file): bool => file_exists($file))) {
                return;
            }

            foreach ($processes as $process) {
                if (! $process->running()) {
                    $this->fail('Worker berhenti sebelum siap. Output: '.$process->output().' Error: '.$process->errorOutput());
                }
            }

            usleep(50_000);
        }

        $this->fail('Worker tidak siap dalam 60 detik.');
    }

    /**
     * @return array{status: string, kode?: string, class?: string, message?: string}
     */
    private function readResult(string $path): array
    {
        $this->assertFileExists($path, 'Worker tidak menulis hasil.');

        $decoded = json_decode((string) file_get_contents($path), true);

        $this->assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @return array<string, string>
     */
    private function databaseEnvironment(): array
    {
        $connection = config('database.connections.mysql');

        return [
            'APP_ENV' => 'testing',
            'APP_KEY' => (string) config('app.key'),
            'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) ($connection['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($connection['port'] ?? '3306'),
            'DB_DATABASE' => (string) ($connection['database'] ?? 'testing'),
            'DB_USERNAME' => (string) ($connection['username'] ?? 'root'),
            'DB_PASSWORD' => (string) ($connection['password'] ?? ''),
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ];
    }
}
