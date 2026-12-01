<?php

namespace Database\Seeders;

use App\Enums\MenuCategory;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dataset deterministik untuk verifikasi NFR (#43).
 *
 * Seeder ini bersifat destruktif: seluruh pesanan dan menu lama dihapus agar
 * jumlah data selalu tepat 100 menu dan 500 pesanan. Jalankan hanya pada
 * database demo/verifikasi, bukan database produksi.
 */
class NfrDatasetSeeder extends Seeder
{
    public const MENU_TOTAL = 100;

    public const ORDER_TOTAL = 500;

    public const TODAY_ORDER_TOTAL = 200;

    public const BENCHMARK_MENU = 'Menu NFR 01';

    public const BENCHMARK_STOCK = 2000;

    private const BASE_MENU_TOTAL = 50;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->clearTransactionalData();
        });

        $this->call(DatabaseSeeder::class);

        DB::transaction(function (): void {
            $this->seedNfrMenus();
            $this->seedOrders();
        });

        $menus = DB::table('menu_items')->count();
        $orders = DB::table('orders')->count();

        $this->command?->info(sprintf(
            'Dataset NFR siap: %d menu dan %d pesanan.',
            $menus,
            $orders,
        ));
    }

    private function clearTransactionalData(): void
    {
        // Urutan mengikuti foreign key: child lebih dulu.
        foreach ([
            'payment_events',
            'payments',
            'order_status_logs',
            'order_items',
            'orders',
            'menu_items',
        ] as $table) {
            DB::table($table)->delete();
        }
    }

    private function seedNfrMenus(): void
    {
        $categories = MenuCategory::cases();
        $now = now();
        $rows = [];

        for ($index = 1; $index <= self::MENU_TOTAL - self::BASE_MENU_TOTAL; $index++) {
            $rows[] = [
                'nama_menu' => sprintf('Menu NFR %02d', $index),
                'kategori' => $categories[($index - 1) % count($categories)]->value,
                'harga' => 9000 + ($index * 500),
                'stok' => $index === 1 ? self::BENCHMARK_STOCK : 40 + ($index * 3),
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('menu_items')->insert($rows);
    }

    private function seedOrders(): void
    {
        $pemesan = User::query()->where('username', 'pemesan')->firstOrFail();
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();

        /** @var array<int, array{id: int, harga: string|float}> $menus */
        $menus = DB::table('menu_items')
            ->orderBy('id')
            ->get(['id', 'harga'])
            ->map(fn (object $menu): array => [
                'id' => (int) $menu->id,
                'harga' => (float) $menu->harga,
            ])
            ->all();

        $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $today = Carbon::now($timezone)->startOfDay();
        $sequences = [];

        for ($index = 1; $index <= self::ORDER_TOTAL; $index++) {
            $createdAtLocal = $this->orderTimestamp($today, $index);
            $dateKey = $createdAtLocal->format('Ymd');
            $sequences[$dateKey] = ($sequences[$dateKey] ?? 0) + 1;

            $kode = sprintf('KNT-%s-%03d', $dateKey, $sequences[$dateKey]);
            [$status, $paymentStatus] = $this->orderPlan($index);
            [$lines, $total] = $this->orderLines($menus, $index);
            $createdAt = $createdAtLocal->copy()->utc();
            $isWalkIn = $index % 5 === 0;
            $actorId = $isWalkIn ? $kasir->id : $pemesan->id;

            $orderId = DB::table('orders')->insertGetId([
                'kode_pesanan' => $kode,
                'user_id' => $isWalkIn ? null : $pemesan->id,
                'kasir_id' => $isWalkIn ? $kasir->id : null,
                'nama_pemesan' => $isWalkIn ? 'Pemesan Walk-in '.$index : $pemesan->nama_lengkap,
                'tipe_pesanan' => $isWalkIn ? OrderType::WalkIn->value : OrderType::Online->value,
                'total_harga' => $total,
                'status_pesanan' => $status->value,
                'catatan_pesanan' => null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $itemRows = [];

            foreach ($lines as $line) {
                $itemRows[] = [
                    'order_id' => $orderId,
                    'menu_id' => $line['menu_id'],
                    'jumlah' => $line['jumlah'],
                    'harga_satuan' => $line['harga_satuan'],
                    'subtotal' => $line['subtotal'],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];
            }

            DB::table('order_items')->insert($itemRows);

            $method = $index % 3 === 0 ? PaymentMethod::Midtrans : PaymentMethod::Tunai;

            DB::table('payments')->insert([
                'order_id' => $orderId,
                'metode_bayar' => $method->value,
                'status_bayar' => $paymentStatus->value,
                'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas
                    ? $createdAtLocal->copy()->addMinutes(5)->utc()
                    : null,
                'midtrans_order_id' => $method === PaymentMethod::Midtrans ? $kode : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            DB::table('order_status_logs')->insert(
                $this->statusLogs($orderId, $actorId, $status, $createdAtLocal),
            );
        }
    }

    private function orderTimestamp(Carbon $today, int $index): Carbon
    {
        if ($index <= self::TODAY_ORDER_TOTAL) {
            return $today->copy()->addMinutes(7 * 60 + $index);
        }

        $offset = $index - self::TODAY_ORDER_TOTAL - 1;
        $daysAgo = 1 + intdiv($offset, 10);
        $slot = $offset % 10;

        return $today->copy()
            ->subDays($daysAgo)
            ->addMinutes(9 * 60 + ($slot * 50));
    }

    /**
     * @return array{0: OrderStatus, 1: PaymentStatus}
     */
    private function orderPlan(int $index): array
    {
        return match ($index % 10) {
            0, 1 => [OrderStatus::MenungguKonfirmasi, PaymentStatus::Menunggu],
            2, 3 => [OrderStatus::Diproses, PaymentStatus::Lunas],
            4, 5 => [OrderStatus::SiapDiambil, PaymentStatus::Lunas],
            6, 7, 8 => [OrderStatus::Selesai, PaymentStatus::Lunas],
            default => [OrderStatus::Dibatalkan, PaymentStatus::Dibatalkan],
        };
    }

    /**
     * @param  array<int, array{id: int, harga: float}>  $menus
     * @return array{0: array<int, array{menu_id: int, jumlah: int, harga_satuan: string, subtotal: string}>, 1: string}
     */
    private function orderLines(array $menus, int $index): array
    {
        $menuCount = count($menus);
        $lineCount = 2 + ($index % 2);
        $chosen = [];

        for ($line = 0; $line < $lineCount; $line++) {
            $menuIndex = ($index * 17 + $line * 31) % $menuCount;

            while (in_array($menuIndex, $chosen, true)) {
                $menuIndex = ($menuIndex + 1) % $menuCount;
            }

            $chosen[] = $menuIndex;
        }

        $lines = [];
        $total = 0.0;

        foreach ($chosen as $menuIndex) {
            $menu = $menus[$menuIndex];
            $jumlah = 1 + (($index + $menuIndex) % 3);
            $subtotal = round($menu['harga'] * $jumlah, 2);
            $total += $subtotal;

            $lines[] = [
                'menu_id' => $menu['id'],
                'jumlah' => $jumlah,
                'harga_satuan' => number_format($menu['harga'], 2, '.', ''),
                'subtotal' => number_format($subtotal, 2, '.', ''),
            ];
        }

        return [$lines, number_format($total, 2, '.', '')];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function statusLogs(int $orderId, int $actorId, OrderStatus $status, Carbon $createdAt): array
    {
        $initial = [
            'order_id' => $orderId,
            'user_id' => $actorId,
            'actor_type' => 'user',
            'status_lama' => null,
            'status_baru' => OrderStatus::MenungguKonfirmasi->value,
            'created_at' => $createdAt->copy()->utc(),
        ];

        $transitions = match ($status) {
            OrderStatus::MenungguKonfirmasi => [],
            OrderStatus::Diproses => [
                [OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, 10],
            ],
            OrderStatus::SiapDiambil => [
                [OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, 10],
                [OrderStatus::Diproses, OrderStatus::SiapDiambil, 20],
            ],
            OrderStatus::Selesai => [
                [OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, 10],
                [OrderStatus::Diproses, OrderStatus::SiapDiambil, 20],
                [OrderStatus::SiapDiambil, OrderStatus::Selesai, 30],
            ],
            OrderStatus::Dibatalkan => [
                [OrderStatus::MenungguKonfirmasi, OrderStatus::Dibatalkan, 10],
            ],
        };

        $rows = [$initial];

        foreach ($transitions as [$from, $to, $minutes]) {
            $rows[] = [
                'order_id' => $orderId,
                'user_id' => $actorId,
                'actor_type' => 'user',
                'status_lama' => $from->value,
                'status_baru' => $to->value,
                'created_at' => $createdAt->copy()->addMinutes($minutes)->utc(),
            ];
        }

        return $rows;
    }
}
