<?php

namespace App\Console\Commands;

use App\Models\MenuItem;
use App\Models\Order;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class NfrBenchmark extends Command
{
    protected $signature = 'nfr:benchmark
        {--base-url=http://127.0.0.1:8000 : URL server aplikasi}
        {--samples=20 : Jumlah sampel per endpoint setelah warm-up}
        {--warmup=3 : Jumlah request pemanasan per endpoint}
        {--json= : Simpan hasil lengkap ke file JSON}';

    protected $description = 'Ukur p50/p95 respons katalog, antrean, dan simpan pesanan pada dataset NFR';

    private const THRESHOLD_MS = 3000.0;

    public function handle(): int
    {
        $baseUrl = rtrim((string) $this->option('base-url'), '/');
        $samples = max(1, (int) $this->option('samples'));
        $warmup = max(0, (int) $this->option('warmup'));

        if (! $this->datasetIsReady()) {
            return self::FAILURE;
        }

        $menu = $this->benchmarkMenu();

        if (! $menu instanceof MenuItem) {
            $this->error('Tidak ada menu aktif dengan stok yang cukup untuk menguji simpan pesanan.');

            return self::FAILURE;
        }

        try {
            $pemesan = $this->login($baseUrl, 'pemesan', 'password');
            $kasir = $this->login($baseUrl, 'kasir', 'password');

            $catalog = $pemesan->get('katalog');
            $this->ensureStatus($catalog, 200, 'GET /katalog');
            $token = $this->csrfToken((string) $catalog->getBody(), '/katalog');

            $range = $this->orderDateRange();
            $filteredQueueUrl = 'kasir/orders?'.http_build_query([
                'tanggal_mulai' => $range['start'],
                'tanggal_akhir' => $range['end'],
            ]);

            $results = [
                $this->measure('GET /katalog', $samples, $warmup, function () use ($pemesan): void {
                    $response = $pemesan->get('katalog');
                    $this->ensureStatus($response, 200, 'GET /katalog');
                }),
                $this->measure('GET /kasir/orders (hari ini)', $samples, $warmup, function () use ($kasir): void {
                    $response = $kasir->get('kasir/orders');
                    $this->ensureStatus($response, 200, 'GET /kasir/orders');
                }),
                $this->measure('GET /kasir/orders (filter 500 pesanan)', $samples, $warmup, function () use ($kasir, $filteredQueueUrl): void {
                    $response = $kasir->get($filteredQueueUrl);
                    $this->ensureStatus($response, 200, 'GET /kasir/orders (filter)');
                }),
                $this->measure('POST /pesanan', $samples, $warmup, function () use ($pemesan, $token, $menu): void {
                    $response = $pemesan->post('pesanan', [
                        'form_params' => [
                            '_token' => $token,
                            'items' => [
                                ['menu_id' => $menu->id, 'jumlah' => 1],
                            ],
                            'metode_bayar' => 'tunai',
                            'catatan_pesanan' => null,
                        ],
                    ]);

                    $this->ensureStatus($response, 200, 'POST /pesanan');

                    if (! str_contains($response->getHeaderLine('X-Guzzle-Redirect-History'), '/pesanan/')) {
                        throw new RuntimeException('POST /pesanan tidak berakhir di halaman detail pesanan.');
                    }
                }),
            ];
        } catch (GuzzleException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->renderTable($results);
        $this->writeJson($results, $baseUrl, $samples, $warmup, $menu);

        $failed = collect($results)->contains(
            fn (array $result): bool => $result['p95_ms'] > self::THRESHOLD_MS,
        );

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function datasetIsReady(): bool
    {
        $menus = MenuItem::query()->count();
        $orders = Order::query()->count();

        $this->line(sprintf(
            'Dataset terdeteksi: %d menu, %d pesanan. Ambang p95: %.0f ms.',
            $menus,
            $orders,
            self::THRESHOLD_MS,
        ));

        if ($menus < 100 || $orders < 500) {
            $this->error('Dataset NFR belum siap. Jalankan: php artisan db:seed --class=NfrDatasetSeeder');

            return false;
        }

        return true;
    }

    private function benchmarkMenu(): ?MenuItem
    {
        return MenuItem::query()
            ->where('nama_menu', 'Menu NFR 01')
            ->where('aktif', true)
            ->where('stok', '>=', 100)
            ->first()
            ?? MenuItem::query()
                ->where('aktif', true)
                ->where('stok', '>=', 100)
                ->orderByDesc('stok')
                ->first();
    }

    /**
     * @return array{start: string, end: string}
     */
    private function orderDateRange(): array
    {
        $row = (array) DB::table('orders')
            ->selectRaw('MIN(created_at) AS min_created, MAX(created_at) AS max_created')
            ->first();

        $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        return [
            'start' => Carbon::parse((string) ($row['min_created'] ?? 'now'), 'UTC')
                ->setTimezone($timezone)
                ->format('Y-m-d'),
            'end' => Carbon::parse((string) ($row['max_created'] ?? 'now'), 'UTC')
                ->setTimezone($timezone)
                ->format('Y-m-d'),
        ];
    }

    private function login(string $baseUrl, string $username, string $password): Client
    {
        $client = $this->makeClient($baseUrl, new CookieJar);

        $response = $client->get('login');
        $this->ensureStatus($response, 200, 'GET /login');
        $token = $this->csrfToken((string) $response->getBody(), '/login');

        $response = $client->post('login', [
            'form_params' => [
                '_token' => $token,
                'username' => $username,
                'password' => $password,
            ],
        ]);

        $this->ensureStatus($response, 200, 'POST /login');

        $body = (string) $response->getBody();

        if (str_contains($body, 'name="password"') && str_contains($body, 'name="username"')) {
            throw new RuntimeException(sprintf('Login sebagai %s gagal. Periksa akun demo.', $username));
        }

        return $client;
    }

    private function makeClient(string $baseUrl, CookieJar $cookies): Client
    {
        return new Client([
            'base_uri' => $baseUrl.'/',
            'cookies' => $cookies,
            'http_errors' => false,
            'allow_redirects' => [
                'max' => 10,
                'referer' => true,
                'track_redirects' => true,
            ],
            'timeout' => 60,
            'headers' => [
                'Accept' => 'text/html,application/xhtml+xml',
                'User-Agent' => 'KantinKita-NFR-Benchmark/1.0',
            ],
        ]);
    }

    private function csrfToken(string $html, string $page): string
    {
        if (preg_match('/name="_token"\s+value="([^"]+)"/', $html, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/name="csrf-token"\s+content="([^"]+)"/', $html, $matches) === 1) {
            return $matches[1];
        }

        throw new RuntimeException('Token CSRF tidak ditemukan pada '.$page.'.');
    }

    private function ensureStatus(ResponseInterface $response, int $expected, string $label): void
    {
        if ($response->getStatusCode() === $expected) {
            return;
        }

        throw new RuntimeException(sprintf(
            '%s mengembalikan HTTP %d: %s',
            $label,
            $response->getStatusCode(),
            mb_substr(trim(strip_tags((string) $response->getBody())), 0, 160),
        ));
    }

    /**
     * @param  callable(): void  $request
     * @return array{endpoint: string, samples: int, min_ms: float, p50_ms: float, p95_ms: float, p99_ms: float, max_ms: float, mean_ms: float}
     */
    private function measure(string $label, int $samples, int $warmup, callable $request): array
    {
        for ($index = 0; $index < $warmup; $index++) {
            $request();
        }

        $times = [];

        for ($index = 0; $index < $samples; $index++) {
            $start = hrtime(true);
            $request();
            $times[] = (hrtime(true) - $start) / 1_000_000;
        }

        sort($times);

        return [
            'endpoint' => $label,
            'samples' => $samples,
            'min_ms' => round($times[0], 2),
            'p50_ms' => round($this->percentile($times, 0.50), 2),
            'p95_ms' => round($this->percentile($times, 0.95), 2),
            'p99_ms' => round($this->percentile($times, 0.99), 2),
            'max_ms' => round($times[count($times) - 1], 2),
            'mean_ms' => round(array_sum($times) / count($times), 2),
        ];
    }

    /**
     * @param  array<int, float>  $sorted
     */
    private function percentile(array $sorted, float $percentile): float
    {
        $index = (int) ceil($percentile * count($sorted)) - 1;
        $index = max(0, min($index, count($sorted) - 1));

        return $sorted[$index];
    }

    /**
     * @param  array<int, array{endpoint: string, samples: int, min_ms: float, p50_ms: float, p95_ms: float, p99_ms: float, max_ms: float, mean_ms: float}>  $results
     */
    private function renderTable(array $results): void
    {
        $this->newLine();
        $this->table(
            ['Endpoint', 'n', 'p50 (ms)', 'p95 (ms)', 'p99 (ms)', 'max (ms)', 'Status'],
            array_map(fn (array $result): array => [
                $result['endpoint'],
                $result['samples'],
                number_format($result['p50_ms'], 1, ',', '.'),
                number_format($result['p95_ms'], 1, ',', '.'),
                number_format($result['p99_ms'], 1, ',', '.'),
                number_format($result['max_ms'], 1, ',', '.'),
                $result['p95_ms'] <= self::THRESHOLD_MS ? 'LULUS' : 'GAGAL',
            ], $results),
        );
    }

    /**
     * @param  array<int, array{endpoint: string, samples: int, min_ms: float, p50_ms: float, p95_ms: float, p99_ms: float, max_ms: float, mean_ms: float}>  $results
     */
    private function writeJson(array $results, string $baseUrl, int $samples, int $warmup, MenuItem $menu): void
    {
        $path = (string) $this->option('json');

        if ($path === '') {
            return;
        }

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'base_url' => $baseUrl,
            'samples' => $samples,
            'warmup' => $warmup,
            'threshold_ms' => self::THRESHOLD_MS,
            'environment' => [
                'php' => PHP_VERSION,
                'database_driver' => DB::connection()->getDriverName(),
                'database_server' => (string) (DB::selectOne('SELECT VERSION() AS version')->version ?? ''),
            ],
            'dataset' => [
                'menus' => MenuItem::query()->count(),
                'orders' => Order::query()->count(),
                'benchmark_menu' => $menu->nama_menu,
                'benchmark_menu_stock' => $menu->stok,
            ],
            'results' => $results,
        ];

        file_put_contents(
            $path,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        $this->info('Hasil JSON: '.$path);
    }
}
