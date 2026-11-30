<x-layouts.app :title="__('Antrean Dapur')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Antrean Dapur') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Pesanan yang sudah dibayar dan perlu disiapkan.') }}</p>
            </div>

            <nav class="inline-flex gap-1 rounded-lg border border-ink-900/10 bg-surface p-1" aria-label="{{ __('Filter status antrean') }}">
                @foreach ([
                    ['status' => \App\Enums\OrderStatus::Diproses, 'label' => __('Diproses')],
                    ['status' => \App\Enums\OrderStatus::SiapDiambil, 'label' => __('Siap Diambil')],
                ] as $filter)
                    <a
                        href="{{ route('dapur.queue', ['status' => $filter['status']->value]) }}"
                        @class([
                            'inline-flex min-h-11 items-center justify-center rounded-md px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500',
                            'bg-accent-soft text-accent-soft-text' => $selectedStatus === $filter['status'],
                            'text-ink-700 hover:bg-ink-900/5 hover:text-ink-900' => $selectedStatus !== $filter['status'],
                        ])
                        @if ($selectedStatus === $filter['status']) aria-current="page" @endif
                    >
                        {{ $filter['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>

        @if ($errors->any())
            <x-alert type="error">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($orders->isEmpty())
            @if ($selectedStatus === \App\Enums\OrderStatus::SiapDiambil)
                <x-empty-state
                    icon="heroicon-o-check-badge"
                    :title="__('Belum ada pesanan siap diambil')"
                    :description="__('Pesanan yang sudah siap akan muncul di sini.')"
                />
            @else
                <x-empty-state
                    icon="heroicon-o-fire"
                    :title="__('Tidak ada pesanan yang perlu disiapkan')"
                    :description="__('Pesanan lunas berstatus Diproses akan muncul di sini.')"
                />
            @endif
        @else
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($orders as $order)
                    <article class="flex h-full min-w-0 flex-col rounded-card border border-ink-900/10 bg-surface shadow-card">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ink-900/10 px-5 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $order) }}" class="break-words font-display text-lg font-semibold text-link hover:underline">
                                    {{ $order->kode_pesanan }}
                                </a>
                                <p class="mt-1 text-xs text-ink-700">
                                    {{ __('Diperbarui') }} {{ local_time($order->updated_at) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($order->payment)
                                    <x-payment-badge :status="$order->payment->status_bayar" />
                                @endif

                                <x-status-badge :status="$order->status_pesanan" />
                            </div>
                        </div>

                        <div class="flex-1 px-5 py-4">
                            <h2 class="text-xs font-semibold uppercase tracking-wide text-ink-700">{{ __('Item Pesanan') }}</h2>

                            <ul class="mt-2 divide-y divide-ink-900/10">
                                @foreach ($order->items as $item)
                                    <li class="flex items-start justify-between gap-3 py-2">
                                        <span class="min-w-0 break-words text-sm font-medium text-ink-900">
                                            {{ $item->menu?->nama_menu ?? __('Menu tidak tersedia') }}
                                        </span>
                                        <span class="shrink-0 rounded-full bg-ink-100 px-2 py-0.5 text-xs font-semibold text-ink-900">
                                            {{ $item->jumlah }}x
                                        </span>
                                    </li>
                                @endforeach
                            </ul>

                            @if ($order->catatan_pesanan)
                                <div class="mt-4 rounded-lg border border-brand-600/20 bg-accent-soft px-4 py-3 text-accent-soft-text">
                                    <div class="flex items-center gap-2">
                                        <x-heroicon-o-chat-bubble-left-ellipsis class="h-4 w-4 shrink-0" />
                                        <p class="text-xs font-semibold uppercase tracking-wide">{{ __('Catatan') }}</p>
                                    </div>
                                    <p class="mt-1 break-words text-sm">{{ $order->catatan_pesanan }}</p>
                                </div>
                            @endif
                        </div>

                        <div class="border-t border-ink-900/10 px-5 py-4">
                            @if ($order->status_pesanan === \App\Enums\OrderStatus::Diproses)
                                <form method="POST" action="{{ route('dapur.orders.ready', $order) }}">
                                    @csrf

                                    <x-button type="submit" class="min-h-11 w-full sm:w-auto">
                                        <x-heroicon-o-check-badge class="h-4 w-4" />
                                        {{ __('Siap Diambil') }}
                                    </x-button>
                                </form>
                            @else
                                <p class="text-sm text-ink-700">{{ __('Pesanan ini sudah siap dan menunggu diambil.') }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
