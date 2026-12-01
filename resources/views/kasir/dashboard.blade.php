<x-layouts.app :title="__('Dashboard Kasir')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Dashboard Kasir') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Ringkasan operasional dan antrean pesanan hari ini.') }}</p>
                <p class="mt-1 text-xs text-ink-700">{{ local_date(now()) }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('kasir.orders.walk-in.create')">
                    <x-heroicon-o-plus class="h-4 w-4" />
                    {{ __('Input Pesanan Walk-in') }}
                </x-button>

                <x-button :href="route('kasir.reports.index')" variant="secondary">
                    <x-heroicon-o-chart-bar class="h-4 w-4" />
                    {{ __('Laporan Penjualan') }}
                </x-button>
            </div>
        </div>

        @error('stok')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror

        <div class="grid gap-4 sm:grid-cols-2">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-700">
                    {{ __('Pesanan Aktif Hari Ini') }}
                </p>
                <p class="mt-2 font-display text-3xl font-semibold text-ink-900">{{ $summary['active_orders'] }}</p>
                <p class="mt-1 text-sm text-ink-700">{{ __('Pesanan yang belum selesai atau dibatalkan.') }}</p>

                <a href="{{ route('kasir.orders.index') }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-link hover:underline">
                    {{ __('Lihat semua antrean') }}
                </a>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-700">
                    {{ __('Pendapatan (Selesai & Lunas)') }}
                </p>
                <p class="mt-2 font-display text-3xl font-semibold text-ink-900">{{ rupiah($summary['revenue']) }}</p>
                <p class="mt-1 text-sm text-ink-700">{{ __('Hanya pesanan selesai dengan pembayaran lunas hari ini.') }}</p>

                <a href="{{ route('kasir.reports.index') }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-link hover:underline">
                    {{ __('Lihat laporan penjualan') }}
                </a>
            </x-card>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start">
            <x-card :padding="false" class="min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ink-900/10 px-5 py-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-ink-900">{{ __('Antrean Masuk') }}</h2>
                        <p class="mt-1 text-sm text-ink-700">{{ __('Pesanan aktif hari ini, diproses dari yang paling lama.') }}</p>
                    </div>

                    <x-button :href="route('kasir.orders.index')" variant="ghost" size="sm" class="min-h-11">
                        {{ __('Lihat semua') }}
                    </x-button>
                </div>

                @if ($orders->isEmpty())
                    <div class="p-5">
                        <x-empty-state
                            icon="heroicon-o-queue-list"
                            :title="__('Belum ada pesanan aktif hari ini')"
                            :description="__('Pesanan baru akan muncul di sini.')"
                            :heading-level="2"
                        >
                            <x-slot:action>
                                <x-button :href="route('kasir.orders.walk-in.create')" variant="secondary" size="sm" class="min-h-11">
                                    {{ __('Input Pesanan Walk-in') }}
                                </x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </div>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-ink-900/10 text-left text-sm">
                            <thead class="bg-ink-50 text-xs uppercase tracking-wide text-ink-700">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('Kode') }}</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('Waktu') }}</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('Pemesan') }}</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('Total') }}</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('Bayar') }}</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ __('Status') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-ink-900/10">
                                @foreach ($orders as $order)
                                    <tr class="align-top">
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <a href="{{ route('orders.show', $order) }}" class="font-semibold text-link hover:underline">
                                                {{ $order->kode_pesanan }}
                                            </a>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 text-ink-700">
                                            {{ local_time($order->created_at) }}
                                        </td>

                                        <td class="px-4 py-3">
                                            <p class="min-w-32 break-words font-medium text-ink-900">{{ $order->nama_pemesan }}</p>

                                            @if ($order->tipe_pesanan === \App\Enums\OrderType::WalkIn)
                                                <x-badge color="neutral" class="mt-1">{{ __('Walk-in') }}</x-badge>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 font-medium text-ink-900">
                                            {{ rupiah($order->total_harga) }}
                                        </td>

                                        <td class="px-4 py-3">
                                            @if ($order->payment)
                                                <x-payment-badge :status="$order->payment->status_bayar" />
                                            @else
                                                <x-badge color="neutral">{{ __('Belum tercatat') }}</x-badge>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3">
                                            <x-status-badge :status="$order->status_pesanan" />
                                        </td>

                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap justify-end gap-2">
                                                @include('kasir.orders._actions', ['order' => $order])
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <ul class="divide-y divide-ink-900/10 md:hidden">
                        @foreach ($orders as $order)
                            <li class="space-y-3 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <a href="{{ route('orders.show', $order) }}" class="break-words font-semibold text-link hover:underline">
                                            {{ $order->kode_pesanan }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-700">{{ local_time($order->created_at) }}</p>
                                    </div>

                                    <x-status-badge :status="$order->status_pesanan" class="shrink-0" />
                                </div>

                                <dl class="grid grid-cols-2 gap-3 text-sm">
                                    <div class="min-w-0">
                                        <dt class="text-xs text-ink-700">{{ __('Pemesan') }}</dt>
                                        <dd class="mt-0.5 break-words font-medium text-ink-900">{{ $order->nama_pemesan }}</dd>

                                        @if ($order->tipe_pesanan === \App\Enums\OrderType::WalkIn)
                                            <x-badge color="neutral" class="mt-1">{{ __('Walk-in') }}</x-badge>
                                        @endif
                                    </div>

                                    <div>
                                        <dt class="text-xs text-ink-700">{{ __('Total') }}</dt>
                                        <dd class="mt-0.5 font-medium text-ink-900">{{ rupiah($order->total_harga) }}</dd>
                                    </div>

                                    <div>
                                        <dt class="text-xs text-ink-700">{{ __('Bayar') }}</dt>
                                        <dd class="mt-1">
                                            @if ($order->payment)
                                                <x-payment-badge :status="$order->payment->status_bayar" />
                                            @else
                                                <x-badge color="neutral">{{ __('Belum tercatat') }}</x-badge>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>

                                <div class="flex flex-wrap gap-2">
                                    @include('kasir.orders._actions', ['order' => $order])
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <x-card :padding="false">
                <div class="border-b border-ink-900/10 px-5 py-4">
                    <h2 class="font-display text-lg font-semibold text-ink-900">{{ __('Stok Cepat') }}</h2>
                    <p class="mt-1 text-sm text-ink-700">{{ __('Menu aktif dengan stok terendah. Simpan untuk memperbarui ketersediaan.') }}</p>
                </div>

                @if ($menus->isEmpty())
                    <div class="p-5">
                        <x-empty-state
                            icon="heroicon-o-squares-2x2"
                            :title="__('Belum ada menu aktif')"
                            :description="__('Tambahkan menu agar widget stok cepat terisi.')"
                            :heading-level="2"
                        >
                            <x-slot:action>
                                <x-button :href="route('kasir.menus.create')" variant="secondary" size="sm" class="min-h-11">
                                    {{ __('Tambah Menu') }}
                                </x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </div>
                @else
                    <ul class="divide-y divide-ink-900/10">
                        @foreach ($menus as $menu)
                            <li class="space-y-2 px-5 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="break-words text-sm font-semibold text-ink-900">{{ $menu->nama_menu }}</p>
                                        <p class="mt-0.5 text-xs text-ink-700">{{ $menu->kategori->label() }}</p>
                                    </div>

                                    <x-stock-badge :stock="$menu->stok" :active="$menu->aktif" class="shrink-0" />
                                </div>

                                <x-stock-form :menu="$menu" id-prefix="dashboard" wide />
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="border-t border-ink-900/10 px-5 py-4">
                    <x-button :href="route('kasir.menus.index')" variant="ghost" size="sm" class="min-h-11">
                        {{ __('Kelola Menu & Stok') }}
                    </x-button>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
