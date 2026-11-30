<?php

namespace App\Http\Controllers\Dapur;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderQueueController extends Controller
{
    public function index(Request $request): View
    {
        $selectedStatus = $request->query('status') === OrderStatus::SiapDiambil->value
            ? OrderStatus::SiapDiambil
            : OrderStatus::Diproses;

        $orders = Order::query()
            ->with(['items.menu', 'payment'])
            ->where('status_pesanan', $selectedStatus->value)
            ->whereHas('payment', function (Builder $query): void {
                $query->where('status_bayar', PaymentStatus::Lunas->value);
            })
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get();

        return view('dapur.queue', [
            'orders' => $orders,
            'selectedStatus' => $selectedStatus,
        ]);
    }

    public function ready(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $orderService->transition($order, OrderStatus::SiapDiambil, $user);

        return redirect()
            ->route('dapur.queue')
            ->with('success', __('Pesanan :kode siap diambil.', ['kode' => $order->kode_pesanan]));
    }
}
