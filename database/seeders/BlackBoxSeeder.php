<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Data deterministik untuk skenario black box Tabel 21 (issue #42).
 *
 * Jalankan manual setelah migrasi:
 * php artisan db:seed --class=BlackBoxSeeder
 *
 * Seeder ini mengatur ulang pesanan dengan kode tetap dan stok awal skenario,
 * sehingga aman dijalankan berulang sebelum mengambil screenshot.
 */
class BlackBoxSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const ORDER_CODES = [
        'KNT-20261125-015',
        'KNT-20261125-016',
        'KNT-20261125-017',
        'KNT-20261125-018',
        'KNT-20261125-019',
        'KNT-20261125-020',
    ];

    public function run(): void
    {
        // Akun demo dan 50 menu dasar.
        $this->call(DatabaseSeeder::class);

        DB::transaction(function (): void {
            Order::query()
                ->whereIn('kode_pesanan', self::ORDER_CODES)
                ->delete();

            $pemesan = User::query()->where('username', 'pemesan')->firstOrFail();
            $kasir = User::query()->where('username', 'kasir')->firstOrFail();

            $menus = MenuItem::query()
                ->whereIn('nama_menu', [
                    'Nasi Goreng Ayam',
                    'Mie Ayam Original',
                    'Es Teh Manis',
                    'Kopi Hitam',
                    'Teh Hangat',
                ])
                ->get()
                ->keyBy('nama_menu');

            $nasi = $menus->get('Nasi Goreng Ayam');
            $mie = $menus->get('Mie Ayam Original');
            $teh = $menus->get('Es Teh Manis');
            $kopi = $menus->get('Kopi Hitam');
            $tehHangat = $menus->get('Teh Hangat');

            if (! $nasi instanceof MenuItem || ! $mie instanceof MenuItem || ! $teh instanceof MenuItem
                || ! $kopi instanceof MenuItem || ! $tehHangat instanceof MenuItem) {
                throw new \RuntimeException('Menu dasar untuk BlackBoxSeeder tidak lengkap.');
            }

            // BB-03: pesanan KNT-20261125-015 menunggu verifikasi pembayaran.
            $this->createOrder(
                kode: 'KNT-20261125-015',
                pemesan: $pemesan,
                kasir: $kasir,
                status: OrderStatus::MenungguKonfirmasi,
                paymentStatus: PaymentStatus::Menunggu,
                items: [['menu' => $nasi, 'jumlah' => 2]],
                createdAt: $this->at('09:00'),
            );

            // BB-04: pesanan KNT-20261125-016 siap dibatalkan dan stoknya dikembalikan.
            $this->createOrder(
                kode: 'KNT-20261125-016',
                pemesan: $pemesan,
                kasir: $kasir,
                status: OrderStatus::MenungguKonfirmasi,
                paymentStatus: PaymentStatus::Menunggu,
                items: [['menu' => $teh, 'jumlah' => 2]],
                createdAt: $this->at('10:00'),
            );

            // BB-05: dua transaksi selesai + lunas, total Rp80.000.
            $this->createOrder(
                kode: 'KNT-20261125-017',
                pemesan: $pemesan,
                kasir: $kasir,
                status: OrderStatus::Selesai,
                paymentStatus: PaymentStatus::Lunas,
                items: [
                    ['menu' => $nasi, 'jumlah' => 2],
                    ['menu' => $teh, 'jumlah' => 1],
                ],
                createdAt: $this->at('11:00'),
            );

            $this->createOrder(
                kode: 'KNT-20261125-018',
                pemesan: $pemesan,
                kasir: $kasir,
                status: OrderStatus::Selesai,
                paymentStatus: PaymentStatus::Lunas,
                items: [['menu' => $mie, 'jumlah' => 3]],
                createdAt: $this->at('12:00'),
            );

            // T-13: pesanan batal dan pesanan selesai yang belum lunas tidak masuk laporan.
            $this->createOrder(
                kode: 'KNT-20261125-019',
                pemesan: $pemesan,
                kasir: $kasir,
                status: OrderStatus::Dibatalkan,
                paymentStatus: PaymentStatus::Dibatalkan,
                items: [['menu' => $kopi, 'jumlah' => 1]],
                createdAt: $this->at('13:00'),
            );

            $this->createOrder(
                kode: 'KNT-20261125-020',
                pemesan: $pemesan,
                kasir: $kasir,
                status: OrderStatus::Selesai,
                paymentStatus: PaymentStatus::Menunggu,
                items: [['menu' => $tehHangat, 'jumlah' => 1]],
                createdAt: $this->at('14:00'),
            );

            // Stok awal untuk skenario BB-01 dan BB-02.
            MenuItem::query()->where('nama_menu', 'Nasi Goreng Ayam')->update(['stok' => 12, 'aktif' => true]);
            MenuItem::query()->where('nama_menu', 'Mie Ayam Original')->update(['stok' => 1, 'aktif' => true]);
            MenuItem::query()->where('nama_menu', 'Es Teh Manis')->update(['stok' => 20, 'aktif' => true]);
        });
    }

    /**
     * @param  list<array{menu: MenuItem, jumlah: int}>  $items
     */
    private function createOrder(
        string $kode,
        User $pemesan,
        User $kasir,
        OrderStatus $status,
        PaymentStatus $paymentStatus,
        array $items,
        Carbon $createdAt,
    ): void {
        $total = '0.00';

        foreach ($items as $item) {
            $subtotal = bcmul((string) $item['menu']->harga, (string) $item['jumlah'], 2);
            $total = bcadd($total, $subtotal, 2);
        }

        $order = Order::create([
            'kode_pesanan' => $kode,
            'user_id' => $pemesan->id,
            'kasir_id' => null,
            'nama_pemesan' => 'Siti Aminah',
            'tipe_pesanan' => OrderType::Online,
            'total_harga' => $total,
            'status_pesanan' => $status,
            'catatan_pesanan' => null,
        ]);

        $order->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        foreach ($items as $item) {
            $subtotal = bcmul((string) $item['menu']->harga, (string) $item['jumlah'], 2);
            $orderItem = $order->items()->create([
                'menu_id' => $item['menu']->id,
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $item['menu']->harga,
                'subtotal' => $subtotal,
            ]);
            $orderItem->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }

        $payment = $order->payment()->create([
            'metode_bayar' => PaymentMethod::Tunai,
            'status_bayar' => $paymentStatus,
            'waktu_bayar' => $paymentStatus === PaymentStatus::Lunas
                ? $createdAt->copy()->addMinutes(10)
                : null,
        ]);
        $payment->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        $this->logStatus($order, $pemesan, null, OrderStatus::MenungguKonfirmasi, $createdAt);

        if ($status === OrderStatus::Dibatalkan) {
            $this->logStatus(
                $order,
                $kasir,
                OrderStatus::MenungguKonfirmasi,
                OrderStatus::Dibatalkan,
                $createdAt->copy()->addMinutes(5),
            );

            return;
        }

        if ($status === OrderStatus::Selesai) {
            $this->logStatus(
                $order,
                $kasir,
                OrderStatus::MenungguKonfirmasi,
                OrderStatus::Diproses,
                $createdAt->copy()->addMinutes(5),
            );
            $this->logStatus(
                $order,
                $kasir,
                OrderStatus::Diproses,
                OrderStatus::SiapDiambil,
                $createdAt->copy()->addMinutes(10),
            );
            $this->logStatus(
                $order,
                $kasir,
                OrderStatus::SiapDiambil,
                OrderStatus::Selesai,
                $createdAt->copy()->addMinutes(15),
            );
        }
    }

    private function logStatus(
        Order $order,
        User $actor,
        ?OrderStatus $from,
        OrderStatus $to,
        Carbon $at,
    ): void {
        $log = $order->statusLogs()->create([
            'user_id' => $actor->id,
            'actor_type' => 'user',
            'status_lama' => $from,
            'status_baru' => $to,
        ]);

        $log->forceFill(['created_at' => $at])->save();
    }

    private function at(string $time): Carbon
    {
        return Carbon::parse('2026-11-25 '.$time, 'Asia/Jakarta')->utc();
    }
}
