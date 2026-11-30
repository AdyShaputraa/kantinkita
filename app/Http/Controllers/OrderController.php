<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $order = $orderService->createOnline($user, $request->validated());

        return redirect()
            ->route('orders.show', $order)
            ->with('success', __('Pesanan :kode berhasil dibuat.', ['kode' => $order->kode_pesanan]));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items.menu', 'payment', 'statusLogs.user', 'pemesan', 'kasir']);

        return view('orders.show', [
            'order' => $order,
            'timeline' => $this->timeline($order),
            'nextStep' => $this->nextStep($order),
            'nextStepIcon' => $this->nextStepIcon($order),
            'paymentMessage' => $this->paymentMessage($order),
        ]);
    }

    /**
     * @return array<int, array{label: string, description: string, time: string, actor: string|null, state: string}>
     */
    private function timeline(Order $order): array
    {
        $logs = $order->statusLogs->sortBy('created_at')->values();
        $lastIndex = $logs->count() - 1;

        return $logs
            ->map(function (OrderStatusLog $log, int $index) use ($lastIndex, $order): array {
                $state = match (true) {
                    $log->status_baru === OrderStatus::Dibatalkan => 'cancelled',
                    $index === $lastIndex && $order->status_pesanan->isActive() => 'current',
                    default => 'done',
                };

                return [
                    'label' => $log->status_baru->label(),
                    'description' => $log->status_lama instanceof OrderStatus
                        ? __('Dari :status', ['status' => $log->status_lama->label()])
                        : __('Status awal pesanan.'),
                    'time' => local_time($log->created_at),
                    'actor' => $log->user?->nama_lengkap,
                    'state' => $state,
                ];
            })
            ->all();
    }

    private function nextStep(Order $order): string
    {
        if ($order->status_pesanan === OrderStatus::MenungguKonfirmasi
            && $order->payment?->status_bayar === PaymentStatus::Lunas) {
            return __('Pembayaran sudah diverifikasi. Pesanan menunggu diproses oleh kasir.');
        }

        return match ($order->status_pesanan) {
            OrderStatus::MenungguKonfirmasi => __('Pesanan menunggu verifikasi pembayaran oleh kasir. Setelah lunas, pesanan akan diproses.'),
            OrderStatus::Diproses => __('Pesanan sedang disiapkan. Tunggu panggilan di kasir.'),
            OrderStatus::SiapDiambil => __('Pesanan siap diambil. Tunjukkan kode pesanan ke kasir.'),
            OrderStatus::Selesai => __('Pesanan sudah selesai. Terima kasih.'),
            OrderStatus::Dibatalkan => __('Pesanan ini dibatalkan. Hubungi kasir bila ada pertanyaan.'),
        };
    }

    private function nextStepIcon(Order $order): string
    {
        if ($order->status_pesanan === OrderStatus::MenungguKonfirmasi
            && $order->payment?->status_bayar === PaymentStatus::Lunas) {
            return 'heroicon-o-check-badge';
        }

        return match ($order->status_pesanan) {
            OrderStatus::MenungguKonfirmasi => 'heroicon-o-clock',
            OrderStatus::Diproses => 'heroicon-o-fire',
            OrderStatus::SiapDiambil => 'heroicon-o-check-badge',
            OrderStatus::Selesai => 'heroicon-o-check-circle',
            OrderStatus::Dibatalkan => 'heroicon-o-x-circle',
        };
    }

    private function paymentMessage(Order $order): string
    {
        $payment = $order->payment;

        if (! $payment instanceof Payment) {
            return __('Detail pembayaran belum tercatat.');
        }

        if ($payment->status_bayar === PaymentStatus::Lunas) {
            return __('Pembayaran sudah diverifikasi oleh kasir.');
        }

        if ($payment->status_bayar === PaymentStatus::Dibatalkan) {
            return __('Pembayaran dibatalkan bersama pesanan.');
        }

        return match ($payment->metode_bayar) {
            PaymentMethod::Tunai => __('Bayar tunai di kasir dengan menunjukkan kode pesanan.'),
            PaymentMethod::Qris => __('Scan QRIS di kasir, lalu tunjukkan bukti pembayaran.'),
            PaymentMethod::Transfer => __('Transfer sesuai total pesanan, lalu tunjukkan bukti transfer ke kasir.'),
        };
    }
}
