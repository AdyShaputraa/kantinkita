@php
    $user = auth()->user();
    $role = $user?->roleValue();
    $payment = $order->payment;

    $stepStatuses = [
        \App\Enums\OrderStatus::MenungguKonfirmasi,
        \App\Enums\OrderStatus::Diproses,
        \App\Enums\OrderStatus::SiapDiambil,
        \App\Enums\OrderStatus::Selesai,
    ];
    $stepLabels = [__('Menunggu'), __('Diproses'), __('Siap Diambil'), __('Selesai')];
    $isCancelled = $order->status_pesanan === \App\Enums\OrderStatus::Dibatalkan;
    $currentIndex = array_search($order->status_pesanan, $stepStatuses, true);
    $currentStep = $currentIndex === false ? 0 : $currentIndex;
    $progress = $currentStep / 3;

    [$backUrl, $backLabel, $backIcon] = match ($role) {
        'kasir' => [route('kasir.orders.index'), __('Kembali ke antrean'), 'heroicon-o-arrow-left'],
        'dapur' => [route('dapur.queue'), __('Kembali ke antrean dapur'), 'heroicon-o-arrow-left'],
        'admin' => [route('admin.dashboard'), __('Kembali ke dashboard'), 'heroicon-o-arrow-left'],
        default => [route('orders.index'), __('Lihat semua pesanan'), 'heroicon-o-clipboard-document-list'],
    };
@endphp

<x-layouts.app :title="__('Ringkasan Pesanan')">
    <div class="space-y-6" data-motion="order-tracking">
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

                                <button
                                    type="button"
                                    class="mt-2 inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-accent-soft-text/25 bg-surface/50 px-3 py-1.5 text-xs font-semibold text-accent-soft-text transition-colors hover:bg-surface/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2 focus-visible:ring-offset-accent-soft"
                                    data-copy-code="{{ $order->kode_pesanan }}"
                                    data-label-default="{{ __('Salin kode') }}"
                                    data-label-copied="{{ __('Tersalin') }}"
                                    data-label-failed="{{ __('Gagal menyalin') }}"
                                >
                                    <span data-copy-icon="idle" class="inline-flex">
                                        <x-heroicon-o-clipboard-document class="h-4 w-4" />
                                    </span>
                                    <span data-copy-icon="done" class="hidden">
                                        <x-heroicon-o-check class="h-4 w-4" />
                                    </span>
                                    <span data-copy-label aria-live="polite">{{ __('Salin kode') }}</span>
                                </button>
                            </div>

                            <x-status-badge
                                :status="$order->status_pesanan"
                                class="shrink-0"
                                :data-status-pop="$order->status_pesanan->isActive() ? 'true' : null"
                            />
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

                        @if ($payment?->isMidtrans())
                            <div>
                                <dt class="text-xs text-ink-700">{{ __('Kanal Midtrans') }}</dt>
                                <dd class="mt-1 text-sm font-semibold text-ink-900">
                                    {{ $payment->midtransChannelLabel() ?? __('Belum dipilih') }}
                                </dd>
                            </div>

                            @if ($payment->midtrans_transaction_id)
                                <div>
                                    <dt class="text-xs text-ink-700">{{ __('ID Transaksi') }}</dt>
                                    <dd class="mt-1 break-all font-mono text-xs text-ink-900">{{ $payment->midtrans_transaction_id }}</dd>
                                </div>
                            @endif
                        @endif
                    </dl>

                    @if ($payment?->isMidtrans())
                        @if ($payment->status_bayar === \App\Enums\PaymentStatus::Lunas
                            && in_array($payment->midtrans_transaction_status, ['deny', 'cancel', 'expire', 'failure'], true))
                            <x-alert type="warning" class="mt-4">
                                {{ __('Midtrans melaporkan pembayaran dibatalkan setelah lunas. Tinjau refund manual sebelum memproses pesanan.') }}
                            </x-alert>
                        @elseif ($payment->status_bayar === \App\Enums\PaymentStatus::Dibatalkan
                            && in_array($payment->midtrans_transaction_status, ['settlement', 'capture'], true))
                            <x-alert type="warning" class="mt-4">
                                {{ __('Pembayaran Midtrans diterima setelah pesanan dibatalkan. Tinjau refund manual.') }}
                            </x-alert>
                        @endif
                    @endif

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

                    @if ($midtrans['enabled'])
                        <div
                            class="mt-4 rounded-lg border border-ink-900/10 bg-ink-50 p-4"
                            data-midtrans-payment
                            data-token-url="{{ $midtrans['token_url'] }}"
                            data-status-url="{{ $midtrans['status_url'] }}"
                            data-sync-url="{{ $midtrans['sync_url'] }}"
                            data-client-key="{{ $midtrans['client_key'] }}"
                            data-script-url="{{ $midtrans['script_url'] }}"
                            data-auto-open="{{ $midtrans['auto_open'] ? 'true' : 'false' }}"
                        >
                            <p class="text-sm font-semibold text-ink-900">{{ __('Selesaikan pembayaran') }}</p>
                            <p class="mt-1 text-xs text-ink-700">
                                {{ __('Popup Midtrans mendukung QRIS, VA, e-wallet, dan kartu sesuai kanal yang aktif.') }}
                            </p>

                            @if ($payment?->snap_expires_at)
                                <p class="mt-2 text-xs text-ink-700">
                                    {{ __('Sesi pembayaran berakhir :time.', ['time' => local_time($payment->snap_expires_at)]) }}
                                </p>
                            @endif

                            <div class="mt-3 flex flex-wrap gap-2">
                                <x-button type="button" data-midtrans-pay>
                                    <x-heroicon-o-credit-card class="h-4 w-4" />
                                    <span data-midtrans-label>{{ __('Bayar Sekarang') }}</span>
                                </x-button>

                                <x-button type="button" variant="secondary" data-midtrans-sync>
                                    {{ __('Cek status') }}
                                </x-button>
                            </div>

                            <p class="mt-3 text-xs text-ink-700" data-midtrans-message role="status" aria-live="polite"></p>
                        </div>
                    @elseif (! $midtrans['configured'] && Gate::allows('payWithMidtrans', $order))
                        <x-alert type="warning" class="mt-4">
                            {{ __('Midtrans belum dikonfigurasi. Hubungi administrator.') }}
                        </x-alert>
                    @endif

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
                <div class="rounded-card border border-brand-600/20 bg-accent-soft p-5 text-accent-soft-text" data-next-step>
                    <div class="flex items-center gap-2">
                        <x-dynamic-component :component="$nextStepIcon" class="h-5 w-5 shrink-0" />
                        <h2 class="font-display text-lg font-semibold">{{ __('Langkah Berikutnya') }}</h2>
                    </div>

                    <p class="mt-2 text-sm">{{ $nextStep }}</p>

                    <div class="mt-4" data-stepper>
                        <div class="relative">
                            <div class="absolute left-[12.5%] right-[12.5%] top-[5px] h-0.5 -translate-y-1/2 rounded-full bg-ink-900/15" aria-hidden="true">
                                <div
                                    class="h-full origin-left rounded-full {{ $isCancelled ? 'bg-danger-600' : 'bg-success-600' }}"
                                    data-stepper-fill
                                    data-progress="{{ number_format($progress, 4, '.', '') }}"
                                ></div>
                            </div>

                            <ol class="grid grid-cols-4 gap-1" aria-label="{{ __('Progres pesanan') }}">
                                @foreach ($stepStatuses as $index => $stepStatus)
                                    @php
                                        $isDone = ! $isCancelled && $index < $currentStep;
                                        $isCurrent = ! $isCancelled && $index === $currentStep;
                                        $isCancelledStep = $isCancelled && $index === 0;
                                        $stepState = match (true) {
                                            $isDone => 'done',
                                            $isCurrent => 'current',
                                            $isCancelledStep => 'cancelled',
                                            default => 'pending',
                                        };
                                    @endphp

                                    <li class="flex min-w-0 flex-col items-center text-center" @if ($isCurrent) aria-current="step" @endif>
                                        <span
                                            @class([
                                                'h-2.5 w-2.5 rounded-full ring-4 ring-accent-soft',
                                                'bg-success-600' => $isDone,
                                                'bg-brand-600' => $isCurrent,
                                                'bg-danger-600' => $isCancelledStep,
                                                'bg-ink-900/20' => $stepState === 'pending',
                                            ])
                                            data-stepper-dot
                                            data-step-state="{{ $stepState }}"
                                        ></span>

                                        <span @class([
                                            'mt-2 text-[11px] font-medium leading-tight',
                                            'font-semibold' => $isCurrent || $isCancelledStep,
                                            'text-danger-700' => $isCancelledStep,
                                        ])>
                                            {{ $stepLabels[$index] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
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
