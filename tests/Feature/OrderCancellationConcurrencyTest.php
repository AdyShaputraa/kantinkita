<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderCancellationConcurrencyTest extends TestCase
{
    /**
     * Worker memakai koneksi PDO sendiri, sehingga data uji harus sudah commit.
     */
    use DatabaseMigrations;

    public function test_two_parallel_cancellations_restock_exactly_once(): void
    {
        $kasir = User::factory()->kasir()->create();
        $menu = MenuItem::factory()->create(['harga' => 6000, 'stok' => 5]);

        $order = Order::create([
            'kode_pesanan' => 'KNT-20261130-001',
            'user_id' => User::factory()->pemesan()->create()->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => 12000,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
            'catatan_pesanan' => null,
        ]);

        $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
        ]);

        $order->items()->create([
            'menu_id' => $menu->id,
            'jumlah' => 2,
            'harga_satuan' => 6000,
            'subtotal' => 12000,
        ]);

        $directory = storage_path('framework/testing/cancel-race-'.Str::uuid());
        File::ensureDirectoryExists($directory);

        $payloads = [];

        foreach ([1, 2] as $worker) {
            $payloads[$worker] = [
                'action' => 'cancel',
                'user_id' => $kasir->id,
                'order_id' => $order->id,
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
                    ->timeout(60)
                    ->start([
                        PHP_BINARY,
                        base_path('tests/Fixtures/order-race-worker.php'),
                        base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)),
                    ]);
            }

            $this->waitUntilReady([
                $payloads[1]['ready'],
                $payloads[2]['ready'],
            ], $processes);

            file_put_contents($payloads[1]['go'], '1');

            foreach ($processes as $process) {
                $process->wait();
            }

            $results = collect($payloads)
                ->map(fn (array $payload): array => $this->readResult($payload['result']))
                ->values();

            $successful = $results->where('status', 'success');
            $failed = $results->where('status', 'failed');

            $this->assertCount(1, $successful, 'Tepat satu pembatalan harus berhasil.');
            $this->assertCount(1, $failed, 'Pembatalan kedua harus ditolak.');
            $this->assertSame(ValidationException::class, $failed->first()['class']);

            $order->refresh();

            $this->assertSame(OrderStatus::Dibatalkan, $order->status_pesanan);
            $this->assertSame(PaymentStatus::Dibatalkan, $order->payment()->sole()->status_bayar);
            $this->assertSame(7, $menu->fresh()->stok);
            $this->assertSame(1, $order->statusLogs()->count());

            $log = $order->statusLogs()->sole();

            $this->assertSame(OrderStatus::MenungguKonfirmasi, $log->status_lama);
            $this->assertSame(OrderStatus::Dibatalkan, $log->status_baru);
            $this->assertSame($kasir->id, $log->user_id);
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
        $deadline = microtime(true) + 20;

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

        $this->fail('Worker tidak siap dalam 20 detik.');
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
