<x-layouts.app :title="__('Antrean Pesanan')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Antrean Pesanan') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Pesanan hari ini yang masih berjalan.') }}</p>
            </div>

            <x-button :href="route('kasir.orders.walk-in.create')" class="min-h-11">
                <x-heroicon-o-plus class="h-4 w-4" />
                {{ __('Input Pesanan Walk-in') }}
            </x-button>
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
            <x-empty-state
                icon="heroicon-o-queue-list"
                :title="__('Belum ada pesanan aktif hari ini')"
                :description="__('Pesanan baru akan muncul di sini.')"
            >
                <x-slot:action>
                    <x-button :href="route('kasir.orders.walk-in.create')" variant="secondary" size="sm" class="min-h-11">
                        {{ __('Input Pesanan Walk-in') }}
                    </x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <x-card :padding="false">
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
            </x-card>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-ink-700">
                    {{ __('Menampilkan :first-:last dari :total pesanan', ['first' => $orders->firstItem(), 'last' => $orders->lastItem(), 'total' => $orders->total()]) }}
                </p>

                <x-pagination :paginator="$orders" class="w-full sm:w-auto" />
            </div>
        @endif
    </div>
</x-layouts.app>
