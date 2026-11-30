@php
    $user = auth()->user();
    $role = $user?->roleValue();
    $payment = $order->payment;

    [$backUrl, $backLabel, $backIcon] = match ($role) {
        'kasir' => [route('kasir.orders.index'), __('Kembali ke antrean'), 'heroicon-o-arrow-left'],
        'dapur' => [route('dapur.queue'), __('Kembali ke antrean dapur'), 'heroicon-o-arrow-left'],
        'admin' => [route('admin.dashboard'), __('Kembali ke dashboard'), 'heroicon-o-arrow-left'],
        default => [route('orders.index'), __('Lihat semua pesanan'), 'heroicon-o-clipboard-document-list'],
    };
@endphp

<x-layouts.app :title="__('Ringkasan Pesanan')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Ringkasan Pesanan') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Pesanan sudah tercatat. Tunjukkan kode di bawah saat mengambil pesanan.') }}</p>
            </div>

            <x-button :href="$backUrl" variant="ghost">
                <x-dynamic-component :component="$backIcon" class="h-4 w-4" />
                {{ $backLabel }}
            </x-button>
        </div>

        @if ($order->status_pesanan === \App\Enums\OrderStatus::Dibatalkan)
            <div class="rounded-card border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm font-medium text-danger-700">
                {{ __('Pesanan ini dibatalkan. Stok sudah dikembalikan dan pembayaran tidak dilanjutkan.') }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
            <div class="space-y-6">
                <x-card :padding="false">
                    <div class="rounded-t-card border-b border-ink-900/10 bg-accent-soft px-5 py-5 sm:px-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-accent-soft-text">{{ __('Kode Pesanan') }}</p>
                                <p class="mt-1 break-words font-display text-2xl font-semibold text-accent-soft-text sm:text-4xl">
                                    {{ $order->kode_pesanan }}
                                </p>
                            </div>

                            <x-status-badge :status="$order->status_pesanan" class="shrink-0" />
                        </div>

                        <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-accent-soft-text">
                            <div>
                                <dt class="inline font-medium">{{ __('Dibuat') }}:</dt>
                                <dd class="inline">{{ local_time($order->created_at) }}</dd>
                            </div>
                            <div>
                                <dt class="inline font-medium">{{ __('Tipe') }}:</dt>
                                <dd class="inline">{{ $order->tipe_pesanan->label() }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="p-5 sm:p-6">
                        <h2 class="font-display text-lg font-semibold text-ink-900">{{ __('Item Pesanan') }}</h2>

                        <ul class="mt-3 divide-y divide-ink-900/10">
                            @foreach ($order->items as $item)
                                <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="break-words text-sm font-semibold text-ink-900">
                                            {{ $item->menu?->nama_menu ?? __('Menu tidak tersedia') }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-700">
                                            {{ $item->jumlah }} &times; {{ rupiah($item->harga_satuan) }}
                                            <span aria-hidden="true">&middot;</span>
                                            {{ __('Harga saat pesan') }}
                                        </p>
                                    </div>

                                    <p class="text-sm font-semibold text-ink-900">{{ rupiah($item->subtotal) }}</p>
                                </li>
                            @endforeach
                        </ul>

                        @if ($order->catatan_pesanan)
                            <div class="mt-4 rounded-lg border border-ink-900/10 bg-ink-50 px-4 py-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-700">{{ __('Catatan') }}</p>
                                <p class="mt-1 break-words text-sm text-ink-900">{{ $order->catatan_pesanan }}</p>
                            </div>
                        @endif

                        <div class="mt-4 flex items-center justify-between border-t border-ink-900/10 pt-4">
                            <span class="text-sm font-medium text-ink-700">{{ __('Total') }}</span>
                            <span class="font-display text-xl font-semibold text-ink-900">{{ rupiah($order->total_harga) }}</span>
                        </div>
                    </div>
                </x-card>

                <x-card :title="__('Pembayaran')">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-ink-700">{{ __('Metode') }}</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink-900">
                                {{ $payment?->metode_bayar?->label() ?? __('Belum tercatat') }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs text-ink-700">{{ __('Status') }}</dt>
                            <dd class="mt-1">
                                @if ($payment)
                                    <x-payment-badge :status="$payment->status_bayar" />
                                @else
                                    <span class="text-sm text-ink-700">{{ __('Belum tercatat') }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($payment)
                        <div class="mt-4 border-t border-ink-900/10 pt-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-700">{{ __('Riwayat Pembayaran') }}</h3>

                            <ul class="mt-2 space-y-2 text-sm">
                                <li class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="font-medium text-ink-900">{{ __('Menunggu') }}</span>
                                    <span class="text-ink-700">{{ local_time($payment->created_at) }}</span>
                                </li>

                                @if ($payment->status_bayar === \App\Enums\PaymentStatus::Lunas)
                                    <li class="flex flex-wrap items-baseline justify-between gap-2">
                                        <span class="font-medium text-success-700">{{ __('Lunas') }}</span>
                                        <span class="text-ink-700">{{ local_time($payment->waktu_bayar) }}</span>
                                    </li>
                                @elseif ($payment->status_bayar === \App\Enums\PaymentStatus::Dibatalkan)
                                    <li class="flex flex-wrap items-baseline justify-between gap-2">
                                        <span class="font-medium text-danger-700">{{ __('Dibatalkan') }}</span>
                                        <span class="text-ink-700">{{ local_time($payment->updated_at) }}</span>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    <x-alert type="info" class="mt-4">{{ $paymentMessage }}</x-alert>

                    @can('verifyPayment', $order)
                        <form method="POST" action="{{ route('kasir.payments.verify', $order) }}" class="mt-4">
                            @csrf

                            <x-button type="submit">
                                <x-heroicon-o-check-badge class="h-4 w-4" />
                                {{ __('Tandai Lunas') }}
                            </x-button>
                        </form>
                    @endcan
                </x-card>

                <x-card :title="__('Riwayat Status')">
                    <x-timeline :items="$timeline" />
                </x-card>
            </div>

            <aside class="space-y-6 lg:sticky lg:top-20">
                <div class="rounded-card border border-brand-600/20 bg-accent-soft p-5 text-accent-soft-text">
                    <div class="flex items-center gap-2">
                        <x-dynamic-component :component="$nextStepIcon" class="h-5 w-5 shrink-0" />
                        <h2 class="font-display text-lg font-semibold">{{ __('Langkah Berikutnya') }}</h2>
                    </div>

                    <p class="mt-2 text-sm">{{ $nextStep }}</p>
                </div>

                <x-card :title="__('Detail Pemesan')">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-ink-700">{{ __('Nama') }}</dt>
                            <dd class="min-w-0 break-words text-right font-medium text-ink-900">{{ $order->nama_pemesan }}</dd>
                        </div>

                        @if ($order->pemesan)
                            <div class="flex items-start justify-between gap-3">
                                <dt class="shrink-0 text-ink-700">{{ __('Akun') }}</dt>
                                <dd class="min-w-0 break-words text-right font-medium text-ink-900">{{ $order->pemesan->username }}</dd>
                            </div>
                        @endif

                        @if ($order->kasir)
                            <div class="flex items-start justify-between gap-3">
                                <dt class="shrink-0 text-ink-700">{{ __('Kasir') }}</dt>
                                <dd class="min-w-0 break-words text-right font-medium text-ink-900">{{ $order->kasir->nama_lengkap }}</dd>
                            </div>
                        @endif

                        <div class="flex items-start justify-between gap-3">
                            <dt class="shrink-0 text-ink-700">{{ __('Tipe') }}</dt>
                            <dd class="min-w-0 text-right font-medium text-ink-900">{{ $order->tipe_pesanan->label() }}</dd>
                        </div>
                    </dl>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
