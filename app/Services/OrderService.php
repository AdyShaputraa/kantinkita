<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderService
{
    public function __construct(private readonly OrderCodeGenerator $codeGenerator) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOnline(User $user, array $data): Order
    {
        return $this->createOrder([
            'user_id' => $user->id,
            'kasir_id' => null,
            'nama_pemesan' => $user->nama_lengkap,
            'tipe_pesanan' => OrderType::Online,
        ], $user, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createWalkIn(User $kasir, array $data): Order
    {
        return $this->createOrder([
            'user_id' => null,
            'kasir_id' => $kasir->id,
            'nama_pemesan' => (string) $data['nama_pemesan'],
            'tipe_pesanan' => OrderType::WalkIn,
        ], $kasir, $data);
    }

    /**
     * Ubah status pesanan secara atomik dan catat riwayatnya.
     */
    public function transition(Order $order, OrderStatus $target, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $target, $actor): Order {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $current = $locked->status_pesanan;

            if (! $current->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => __('Transisi status pesanan tidak sah.'),
                ]);
            }

            $payment = $locked->payment()->lockForUpdate()->first();

            if ($target === OrderStatus::Diproses && $payment?->status_bayar !== PaymentStatus::Lunas) {
                throw ValidationException::withMessages([
                    'status' => __('Pesanan hanya dapat diproses setelah pembayaran lunas.'),
                ]);
            }

            if ($target === OrderStatus::Dibatalkan) {
                foreach ($locked->items()->with('menu')->get() as $item) {
                    $item->menu?->increment('stok', $item->jumlah);
                }

                $payment?->update(['status_bayar' => PaymentStatus::Dibatalkan]);
            }

            $locked->update(['status_pesanan' => $target]);

            $locked->statusLogs()->create([
                'user_id' => $actor?->id,
                'actor_type' => $actor instanceof User ? 'user' : 'system',
                'status_lama' => $current,
                'status_baru' => $target,
            ]);

            return $locked;
        }, 3);
    }

    /**
     * Batalkan pesanan yang belum diproses atas nama sistem.
     */
    public function cancelBySystem(Order $order): ?Order
    {
        $order->refresh();

        if ($order->status_pesanan !== OrderStatus::MenungguKonfirmasi) {
            return null;
        }

        try {
            return $this->transition($order, OrderStatus::Dibatalkan, null);
        } catch (ValidationException) {
            return null;
        }
    }

    /**
     * @param  array{user_id: int|null, kasir_id: int|null, nama_pemesan: string, tipe_pesanan: OrderType}  $attributes
     * @param  array<string, mixed>  $data
     */
    private function createOrder(array $attributes, User $actor, array $data): Order
    {
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(function () use ($attributes, $actor, $data): Order {
                    return $this->persistOrder($attributes, $actor, $data);
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 3) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Gagal membuat pesanan.');
    }

    /**
     * @param  array{user_id: int|null, kasir_id: int|null, nama_pemesan: string, tipe_pesanan: OrderType}  $attributes
     * @param  array<string, mixed>  $data
     */
    private function persistOrder(array $attributes, User $actor, array $data): Order
    {
        $items = collect($data['items'] ?? [])
            ->map(fn (array $item): array => [
                'menu_id' => (int) $item['menu_id'],
                'jumlah' => (int) $item['jumlah'],
            ])
            ->values();

        if ($items->pluck('menu_id')->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => __('Menu tidak boleh duplikat.'),
            ]);
        }

        $menus = MenuItem::query()
            ->whereIn('id', $items->pluck('menu_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        /** @var array<int, array{menu: MenuItem, jumlah: int, subtotal: string}> $lines */
        $lines = [];
        $total = '0.00';

        foreach ($items as $item) {
            $menu = $menus->get($item['menu_id']);

            if (! $menu instanceof MenuItem) {
                throw ValidationException::withMessages([
                    'items' => __('Menu tidak tersedia.'),
                ]);
            }

            if (! $menu->aktif) {
                throw ValidationException::withMessages([
                    'items' => __('Menu :name tidak tersedia.', ['name' => $menu->nama_menu]),
                ]);
            }

            if ($menu->stok < $item['jumlah']) {
                throw ValidationException::withMessages([
                    'items' => __('Stok :name tidak mencukupi (sisa :stock).', [
                        'name' => $menu->nama_menu,
                        'stock' => $menu->stok,
                    ]),
                ]);
            }

            $subtotal = bcmul((string) $menu->harga, (string) $item['jumlah'], 2);
            $total = bcadd($total, $subtotal, 2);
            $lines[] = [
                'menu' => $menu,
                'jumlah' => $item['jumlah'],
                'subtotal' => $subtotal,
            ];
        }

        $order = Order::create(array_merge($attributes, [
            'kode_pesanan' => $this->codeGenerator->generate(),
            'total_harga' => $total,
            'status_pesanan' => OrderStatus::MenungguKonfirmasi,
            'catatan_pesanan' => $data['catatan_pesanan'] ?? null,
        ]));

        foreach ($lines as $line) {
            $order->items()->create([
                'menu_id' => $line['menu']->id,
                'jumlah' => $line['jumlah'],
                'harga_satuan' => $line['menu']->harga,
                'subtotal' => $line['subtotal'],
            ]);
        }

        $method = $data['metode_bayar'] instanceof PaymentMethod
            ? $data['metode_bayar']
            : PaymentMethod::from((string) $data['metode_bayar']);

        $order->payment()->create([
            'metode_bayar' => $method,
            'status_bayar' => PaymentStatus::Menunggu,
            'waktu_bayar' => null,
            'midtrans_order_id' => $method === PaymentMethod::Midtrans ? $order->kode_pesanan : null,
        ]);

        $order->statusLogs()->create([
            'user_id' => $actor->id,
            'actor_type' => 'user',
            'status_lama' => null,
            'status_baru' => OrderStatus::MenungguKonfirmasi,
        ]);

        foreach ($lines as $line) {
            $line['menu']->decrement('stok', $line['jumlah']);
        }

        return $order;
    }
}
