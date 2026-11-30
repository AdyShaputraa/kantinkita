<?php

namespace App\Http\Controllers\Kasir;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\FilterOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OrderQueueController extends Controller
{
    public function index(FilterOrderRequest $request): View
    {
        $validated = $request->validated();
        $filters = collect($validated)
            ->filter(fn ($value): bool => filled($value))
            ->all();

        $hasFilters = $filters !== [];
        $query = Order::query()->with('payment');

        if ($hasFilters) {
            $timezone = config('app.display_timezone', 'Asia/Jakarta');

            $query
                ->when($filters['kode'] ?? null, fn (Builder $query, string $kode): Builder => $query
                    ->where('kode_pesanan', 'like', '%'.$kode.'%'))
                ->when($filters['status_pesanan'] ?? null, fn (Builder $query, string $status): Builder => $query
                    ->where('status_pesanan', $status))
                ->when($filters['status_bayar'] ?? null, fn (Builder $query, string $status): Builder => $query
                    ->whereHas('payment', fn (Builder $payment): Builder => $payment
                        ->where('status_bayar', $status)));

            if (! empty($filters['tanggal_mulai'])) {
                $query->where('created_at', '>=', Carbon::parse($filters['tanggal_mulai'], $timezone)->startOfDay()->utc());
            }

            if (! empty($filters['tanggal_akhir'])) {
                $query->where('created_at', '<=', Carbon::parse($filters['tanggal_akhir'], $timezone)->endOfDay()->utc());
            }
        } else {
            $query->today()->active();
        }

        $orders = $query
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('kasir.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'hasFilters' => $hasFilters,
            'statusOptions' => collect(OrderStatus::cases())
                ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => $status->label()])
                ->all(),
            'paymentStatusOptions' => collect(PaymentStatus::cases())
                ->mapWithKeys(fn (PaymentStatus $status): array => [$status->value => $status->label()])
                ->all(),
        ]);
    }

    public function process(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Diproses, $orderService, 'Pesanan :kode mulai diproses.');
    }

    public function ready(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::SiapDiambil, $orderService, 'Pesanan :kode siap diambil.');
    }

    public function complete(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Selesai, $orderService, 'Pesanan :kode selesai.');
    }

    private function transition(
        Request $request,
        Order $order,
        OrderStatus $target,
        OrderService $orderService,
        string $message,
    ): RedirectResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $orderService->transition($order, $target, $user);

        return redirect()
            ->route('kasir.orders.index')
            ->with('success', __($message, ['kode' => $order->kode_pesanan]));
    }
}
