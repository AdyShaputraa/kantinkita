<?php

namespace App\Services;

use App\Enums\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class ReportService
{
    /**
     * Ringkasan operasional hari ini menurut zona tampilan (BR-042, BR-043).
     *
     * @return array{active_orders: int, revenue: string}
     */
    public function todaySummary(): array
    {
        return [
            'active_orders' => Order::query()->today()->active()->count(),
            'revenue' => (string) Order::query()->today()->completedPaid()->sum('total_harga'),
        ];
    }

    /**
     * Ringkasan penjualan dan menu terlaris untuk rentang tanggal tampilan (FR-019, BR-041, BR-043, BR-044).
     *
     * @return array{
     *     total_transactions: int,
     *     total_revenue: string,
     *     best_sellers: list<array{
     *         menu_id: int,
     *         nama_menu: string,
     *         kategori_label: string,
     *         total_qty: int,
     *         total_subtotal: string
     *     }>
     * }
     */
    public function salesReport(?string $startDate = null, ?string $endDate = null): array
    {
        $ordersQuery = $this->completedPaidOrders($startDate, $endDate);

        $totalTransactions = (clone $ordersQuery)->count();
        $totalRevenue = (string) ((clone $ordersQuery)->sum('total_harga'));

        $bestSellers = OrderItem::query()
            ->join('menu_items', 'menu_items.id', '=', 'order_items.menu_id')
            ->whereIn('order_items.order_id', (clone $ordersQuery)->select('orders.id'))
            ->groupBy('order_items.menu_id', 'menu_items.nama_menu', 'menu_items.kategori')
            ->selectRaw('order_items.menu_id, menu_items.nama_menu, menu_items.kategori, SUM(order_items.jumlah) as total_qty, COALESCE(SUM(order_items.subtotal), 0) as total_subtotal')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_subtotal')
            ->orderBy('menu_items.nama_menu')
            ->get()
            ->map(function (OrderItem $item): array {
                $rawCategory = (string) $item->getAttribute('kategori');
                $category = MenuCategory::tryFrom($rawCategory);

                return [
                    'menu_id' => (int) $item->getAttribute('menu_id'),
                    'nama_menu' => (string) $item->getAttribute('nama_menu'),
                    'kategori_label' => $category?->label() ?? $rawCategory,
                    'total_qty' => (int) $item->getAttribute('total_qty'),
                    'total_subtotal' => (string) $item->getAttribute('total_subtotal'),
                ];
            })
            ->values()
            ->all();

        return [
            'total_transactions' => $totalTransactions,
            'total_revenue' => $totalRevenue,
            'best_sellers' => $bestSellers,
        ];
    }

    /**
     * Query dasar pesanan selesai dan lunas dalam batas tanggal tampilan (UTC di penyimpanan).
     *
     * @return Builder<Order>
     */
    private function completedPaidOrders(?string $startDate = null, ?string $endDate = null): Builder
    {
        $timezone = config('app.display_timezone', 'Asia/Jakarta');
        $query = Order::query()->completedPaid();

        if ($startDate !== null) {
            $query->where(
                'orders.created_at',
                '>=',
                Carbon::parse($startDate, $timezone)->startOfDay()->utc(),
            );
        }

        if ($endDate !== null) {
            $query->where(
                'orders.created_at',
                '<=',
                Carbon::parse($endDate, $timezone)->endOfDay()->utc(),
            );
        }

        return $query;
    }
}
