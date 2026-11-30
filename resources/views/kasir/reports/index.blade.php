<x-layouts.app :title="__('Laporan Penjualan')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Laporan Penjualan') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Rekap pendapatan dan menu terjual per periode.') }}</p>
            </div>

            <x-button :href="route('kasir.dashboard')" variant="ghost" class="min-h-11">
                {{ __('Kembali ke dashboard') }}
            </x-button>
        </div>

        <x-card :padding="false">
            <form method="GET" action="{{ route('kasir.reports.index') }}" class="grid gap-3 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                <x-input
                    :label="__('Tanggal mulai')"
                    name="tanggal_mulai"
                    type="date"
                    :value="$filters['tanggal_mulai'] ?? null"
                />

                <x-input
                    :label="__('Tanggal akhir')"
                    name="tanggal_akhir"
                    type="date"
                    :value="$filters['tanggal_akhir'] ?? null"
                />

                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-1">
                    <x-button type="submit" variant="secondary" class="min-h-11">
                        {{ __('Terapkan') }}
                    </x-button>

                    @if ($hasCustomDates)
                        <x-button :href="route('kasir.reports.index')" variant="ghost" class="min-h-11">
                            {{ __('Reset') }}
                        </x-button>
                    @endif
                </div>
            </form>
        </x-card>

        @if ($errors->any())
            <x-alert type="error">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-700">
                    {{ __('Transaksi Selesai') }}
                </p>
                <p class="mt-2 font-display text-3xl font-semibold text-ink-900">{{ $report['total_transactions'] }}</p>
                <p class="mt-1 text-sm text-ink-700">{{ __('Jumlah pesanan selesai dengan pembayaran lunas pada periode ini.') }}</p>
            </x-card>

            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-700">
                    {{ __('Pendapatan (Selesai & Lunas)') }}
                </p>
                <p class="mt-2 font-display text-3xl font-semibold text-ink-900">{{ rupiah($report['total_revenue']) }}</p>
                <p class="mt-1 text-sm text-ink-700">{{ __('Total nilai pesanan selesai dan lunas (pesanan batal tidak dihitung).') }}</p>
            </x-card>
        </div>

        <x-card :padding="false">
            <div class="border-b border-ink-900/10 px-5 py-4">
                <h2 class="font-display text-lg font-semibold text-ink-900">{{ __('Rincian Penjualan per Menu') }}</h2>
                <p class="mt-1 text-sm text-ink-700">{{ __('Diurutkan dari jumlah porsi terjual terbanyak.') }}</p>
            </div>

            @if ($report['best_sellers'] === [])
                <div class="p-5">
                    <x-empty-state
                        icon="heroicon-o-chart-bar"
                        :title="__('Belum ada transaksi pada periode ini')"
                        :description="__('Tidak ada pesanan selesai dan lunas pada rentang tanggal yang dipilih.')"
                        :heading-level="2"
                    >
                        @if ($hasCustomDates)
                            <x-slot:action>
                                <x-button :href="route('kasir.reports.index')" variant="secondary" size="sm" class="min-h-11">
                                    {{ __('Reset') }}
                                </x-button>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-ink-900/10 text-left text-sm">
                        <thead class="bg-ink-50 text-xs uppercase tracking-wide text-ink-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">#</th>
                                <th scope="col" class="px-4 py-3 font-semibold">{{ __('Menu') }}</th>
                                <th scope="col" class="px-4 py-3 font-semibold">{{ __('Kategori') }}</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">{{ __('Terjual') }}</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">{{ __('Subtotal') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-ink-900/10">
                            @foreach ($report['best_sellers'] as $index => $item)
                                <tr class="align-top">
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-ink-700">
                                        {{ $index + 1 }}
                                    </td>

                                    <td class="px-4 py-3 font-medium text-ink-900">
                                        {{ $item['nama_menu'] }}
                                    </td>

                                    <td class="px-4 py-3">
                                        <x-badge color="neutral">{{ $item['kategori_label'] }}</x-badge>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-ink-900">
                                        {{ $item['total_qty'] }} {{ __('porsi') }}
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-ink-900">
                                        {{ rupiah($item['total_subtotal']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-ink-900/10 md:hidden">
                    @foreach ($report['best_sellers'] as $index => $item)
                        <li class="space-y-3 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-700">#{{ $index + 1 }}</p>
                                    <p class="mt-0.5 break-words font-medium text-ink-900">{{ $item['nama_menu'] }}</p>
                                </div>

                                <x-badge color="neutral" class="shrink-0">{{ $item['kategori_label'] }}</x-badge>
                            </div>

                            <dl class="grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt class="text-xs text-ink-700">{{ __('Terjual') }}</dt>
                                    <dd class="mt-0.5 font-medium text-ink-900">{{ $item['total_qty'] }} {{ __('porsi') }}</dd>
                                </div>

                                <div class="text-right">
                                    <dt class="text-xs text-ink-700">{{ __('Subtotal') }}</dt>
                                    <dd class="mt-0.5 font-semibold text-ink-900">{{ rupiah($item['total_subtotal']) }}</dd>
                                </div>
                            </dl>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
