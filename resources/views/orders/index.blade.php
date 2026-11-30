<x-layouts.app :title="__('Pesanan Saya')">
    <div class="space-y-6" data-motion="order-tracking">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Pesanan Saya') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Riwayat dan pelacakan status pesanan Anda.') }}</p>
        </div>

        @if ($orders->isEmpty())
            <x-empty-state
                icon="heroicon-o-clipboard-document-list"
                :title="__('Belum ada pesanan')"
                :description="__('Pesanan yang Anda buat akan muncul di sini.')"
                :heading-level="2"
            >
                <x-slot:action>
                    <x-button :href="route('catalog.index')" variant="secondary" size="sm" class="min-h-11">
                        <x-heroicon-o-book-open class="h-4 w-4" />
                        {{ __('Buka Katalog') }}
                    </x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="grid gap-4 lg:grid-cols-2" data-order-list>
                @foreach ($orders as $order)
                    @php
                        $stepStatuses = [
                            \App\Enums\OrderStatus::MenungguKonfirmasi,
                            \App\Enums\OrderStatus::Diproses,
                            \App\Enums\OrderStatus::SiapDiambil,
                            \App\Enums\OrderStatus::Selesai,
                        ];
                        $stepLabels = [__('Menunggu'), __('Diproses'), __('Siap Diambil'), __('Selesai')];
                        $currentStep = array_search($order->status_pesanan, $stepStatuses, true);
                        $isCancelled = $order->status_pesanan === \App\Enums\OrderStatus::Dibatalkan;
                    @endphp

                    <article class="flex h-full min-w-0 flex-col rounded-card border border-ink-900/10 bg-surface shadow-card" data-order-card>
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ink-900/10 px-5 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $order) }}" class="break-words font-display text-lg font-semibold text-link hover:underline">
                                    {{ $order->kode_pesanan }}
                                </a>
                                <p class="mt-1 text-xs text-ink-700">{{ local_time($order->created_at) }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($order->payment)
                                    <x-payment-badge :status="$order->payment->status_bayar" />
                                @else
                                    <x-badge color="neutral">{{ __('Belum tercatat') }}</x-badge>
                                @endif

                                <x-status-badge :status="$order->status_pesanan" />
                            </div>
                        </div>

                        <div class="flex-1 px-5 py-4">
                            <ul class="divide-y divide-ink-900/10">
                                @foreach ($order->items as $item)
                                    <li class="flex flex-wrap items-start justify-between gap-3 py-2 first:pt-0">
                                        <span class="min-w-0 break-words text-sm text-ink-900">
                                            <span class="font-semibold">{{ $item->jumlah }}x</span>
                                            {{ $item->menu?->nama_menu ?? __('Menu tidak tersedia') }}
                                        </span>
                                        <span class="text-sm text-ink-700">{{ rupiah($item->subtotal) }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            @if ($order->catatan_pesanan)
                                <div class="mt-3 rounded-lg border border-ink-900/10 bg-ink-50 px-3 py-2">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-700">{{ __('Catatan') }}</p>
                                    <p class="mt-1 break-words text-sm text-ink-900">{{ $order->catatan_pesanan }}</p>
                                </div>
                            @endif

                            @if ($isCancelled)
                                <div class="mt-4 rounded-lg border border-danger-600/20 bg-danger-50 px-3 py-2 text-sm font-medium text-danger-700">
                                    {{ __('Pesanan dibatalkan') }}
                                </div>
                            @else
                                @php
                                    $progress = $currentStep / 3;
                                @endphp

                                <div class="relative mt-4">
                                    <div class="absolute left-[12.5%] right-[12.5%] top-[5px] h-0.5 -translate-y-1/2 rounded-full bg-ink-900/10" aria-hidden="true">
                                        <div
                                            class="h-full origin-left rounded-full bg-success-600"
                                            data-progress-fill
                                            data-progress="{{ number_format($progress, 4, '.', '') }}"
                                        ></div>
                                    </div>

                                    <ol class="grid grid-cols-4 gap-1" aria-label="{{ __('Progres pesanan') }}">
                                        @foreach ($stepStatuses as $index => $stepStatus)
                                            @php
                                                $isDone = $index < $currentStep;
                                                $isCurrent = $index === $currentStep;
                                                $stepState = match (true) {
                                                    $isDone => 'done',
                                                    $isCurrent => 'current',
                                                    default => 'pending',
                                                };
                                            @endphp

                                            <li class="flex min-w-0 flex-col items-center text-center" @if ($isCurrent) aria-current="step" @endif>
                                                <span
                                                    @class([
                                                        'h-2.5 w-2.5 rounded-full',
                                                        'bg-brand-600 ring-4 ring-brand-500/20' => $isCurrent,
                                                        'bg-success-600 ring-2 ring-surface' => $isDone,
                                                        'bg-ink-900/20 ring-2 ring-surface' => $stepState === 'pending',
                                                    ])
                                                    data-order-dot
                                                    data-step-state="{{ $stepState }}"
                                                ></span>

                                                <span @class([
                                                    'mt-2 text-xs font-medium leading-tight',
                                                    'text-ink-900' => $isCurrent,
                                                    'text-ink-700' => ! $isCurrent,
                                                ])>
                                                    {{ $stepLabels[$index] }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-900/10 px-5 py-4">
                            <div>
                                <p class="text-xs text-ink-700">{{ __('Total') }}</p>
                                <p class="font-display text-xl font-semibold text-ink-900">{{ rupiah($order->total_harga) }}</p>
                            </div>

                            <x-button :href="route('orders.show', $order)" variant="secondary" size="sm" class="min-h-11">
                                {{ __('Lihat Detail') }}
                            </x-button>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-ink-700">
                    {{ __('Menampilkan :first-:last dari :total pesanan', ['first' => $orders->firstItem(), 'last' => $orders->lastItem(), 'total' => $orders->total()]) }}
                </p>

                <x-pagination :paginator="$orders" class="w-full sm:w-auto" />
            </div>
        @endif
    </div>
</x-layouts.app>
