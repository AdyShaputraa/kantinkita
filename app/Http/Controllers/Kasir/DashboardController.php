<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ReportService $reportService): View
    {
        $orders = Order::query()
            ->today()
            ->active()
            ->with('payment')
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(10)
            ->get();

        $menus = MenuItem::query()
            ->where('aktif', true)
            ->orderBy('stok')
            ->orderBy('nama_menu')
            ->limit(6)
            ->get();

        return view('kasir.dashboard', [
            'summary' => $reportService->todaySummary(),
            'orders' => $orders,
            'menus' => $menus,
        ]);
    }
}
