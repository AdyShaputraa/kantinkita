<?php

namespace App\Services;

use App\Models\Order;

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
}
