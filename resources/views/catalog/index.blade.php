@php
    $categoryOptions = collect($categories)
        ->mapWithKeys(fn ($category) => [$category->value => $category->label()])
        ->all();
@endphp

<x-layouts.app :title="__('Katalog Menu')">
    <div
        class="space-y-6"
        x-data="cart({ locale: '{{ app()->getLocale() }}' })"
    >
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Katalog Menu') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Daftar menu aktif, harga, dan sisa stok.') }}</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <div class="space-y-4">
                <x-card :padding="false">
                    <form
                        method="GET"
                        action="{{ route('catalog.index') }}"
                        class="grid gap-3 border-b border-ink-900/10 p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:items-end sm:p-5"
                    >
                        <x-input
                            :label="__('Cari menu')"
                            name="q"
                            :value="$search"
                            :placeholder="__('Nama menu')"
                        />

                        <x-select
                            :label="__('Kategori')"
                            name="kategori"
                            :options="$categoryOptions"
                            :selected="$selectedCategory"
                            :placeholder="__('Semua kategori')"
                        />

                        <div class="flex flex-wrap gap-2">
                            <x-button type="submit" variant="secondary">{{ __('Terapkan') }}</x-button>

                            @if ($hasFilters)
                                <x-button href="{{ route('catalog.index') }}" variant="ghost">{{ __('Reset') }}</x-button>
                            @endif
                        </div>
                    </form>

                    @if ($menus->isEmpty())
                        <div class="p-4 sm:p-5">
                            <x-empty-state
                                icon="heroicon-o-magnifying-glass"
                                :title="__('Menu tidak ditemukan')"
                                :description="$hasFilters
                                    ? __('Ubah kata kunci atau kategori untuk menemukan menu lain.')
                                    : __('Belum ada menu aktif untuk ditampilkan.')"
                            >
                                @if ($hasFilters)
                                    <x-slot:action>
                                        <x-button href="{{ route('catalog.index') }}" variant="secondary" size="sm">
                                            {{ __('Reset') }}
                                        </x-button>
                                    </x-slot:action>
                                @endif
                            </x-empty-state>
                        </div>
                    @else
                        <div class="space-y-4 p-4 sm:p-5">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($menus as $menu)
                                    <article class="flex h-full min-w-0 flex-col justify-between rounded-card border border-ink-900/10 bg-surface p-4 shadow-card sm:p-5">
                                        <div class="min-w-0 space-y-3">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <h2 class="break-words font-display text-lg font-semibold text-ink-900">
                                                        {{ $menu->nama_menu }}
                                                    </h2>
                                                    <p class="mt-1 text-xs font-medium uppercase tracking-wide text-ink-700">
                                                        {{ $menu->kategori->label() }}
                                                    </p>
                                                </div>

                                                <x-stock-badge :stock="$menu->stok" :active="$menu->aktif" class="shrink-0" />
                                            </div>

                                            <dl class="flex items-end justify-between gap-3">
                                                <div>
                                                    <dt class="text-xs text-ink-700">{{ __('Harga') }}</dt>
                                                    <dd class="mt-0.5 text-base font-semibold text-ink-900">
                                                        {{ rupiah($menu->harga) }}
                                                    </dd>
                                                </div>
                                                <div class="text-right">
                                                    <dt class="text-xs text-ink-700">{{ __('Stok') }}</dt>
                                                    <dd class="mt-0.5 text-sm font-semibold {{ $menu->stok > 0 ? 'text-success-700' : 'text-danger-700' }}">
                                                        {{ $menu->stok }}
                                                    </dd>
                                                </div>
                                            </dl>
                                        </div>

                                        <div class="mt-4">
                                            <x-button
                                                type="button"
                                                class="w-full"
                                                :disabled="$menu->stok === 0"
                                                :title="$menu->stok === 0 ? __('Habis') : null"
                                                data-menu-id="{{ $menu->id }}"
                                                data-menu-name="{{ $menu->nama_menu }}"
                                                data-menu-price="{{ (int) $menu->harga }}"
                                                data-menu-stock="{{ $menu->stok }}"
                                                x-on:click="add({ id: Number($el.dataset.menuId), name: $el.dataset.menuName, price: Number($el.dataset.menuPrice), stock: Number($el.dataset.menuStock) })"
                                            >
                                                <x-heroicon-o-plus class="h-4 w-4" />
                                                {{ __('Tambah') }}
                                                <span class="sr-only">{{ $menu->nama_menu }}</span>
                                            </x-button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-900/10 pt-4">
                                <p class="text-xs text-ink-700">
                                    {{ __('Menampilkan :first-:last dari :total menu', ['first' => $menus->firstItem(), 'last' => $menus->lastItem(), 'total' => $menus->total()]) }}
                                </p>

                                <x-pagination :paginator="$menus" class="w-full sm:w-auto" />
                            </div>
                        </div>
                    @endif
                </x-card>
            </div>

            <aside class="lg:sticky lg:top-20" aria-label="{{ __('Keranjang') }}">
                @if ($errors->any())
                    <x-alert type="error" class="mb-4">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <form
                    method="POST"
                    action="{{ route('orders.store') }}"
                    x-on:submit="if (! isValid()) { $event.preventDefault(); }"
                >
                    @csrf

                    <x-card :title="__('Keranjang')">
                        <div x-show="items.length === 0">
                            <x-empty-state
                                icon="heroicon-o-shopping-cart"
                                :title="__('Keranjang masih kosong')"
                                :description="__('Pilih menu lalu tambahkan ke keranjang.')"
                                :heading-level="3"
                                class="border-0 bg-transparent px-0 py-4"
                            />
                        </div>

                        <div x-show="items.length > 0" x-cloak class="space-y-4">
                            <ul class="space-y-3">
                                <template x-for="(item, index) in items" :key="item.id">
                                    <li class="rounded-lg border border-ink-900/10 p-3">
                                        <input type="hidden" :name="`items[${index}][menu_id]`" :value="item.id">
                                        <input type="hidden" :name="`items[${index}][jumlah]`" :value="item.qty">

                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-semibold text-ink-900" x-text="item.name"></p>
                                                <p class="mt-0.5 text-xs text-ink-700">
                                                    <span x-text="format(item.price)"></span>
                                                    <span aria-hidden="true">&middot;</span>
                                                    {{ __('Stok') }}:
                                                    <span x-text="item.stock"></span>
                                                </p>
                                            </div>

                                            <button
                                                type="button"
                                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg p-1.5 text-ink-700 transition hover:bg-danger-50 hover:text-danger-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger-600"
                                                x-on:click="remove(item)"
                                                :aria-label="'{{ __('Hapus') }} ' + item.name"
                                            >
                                                <x-heroicon-o-trash class="h-4 w-4" />
                                            </button>
                                        </div>

                                        <div class="mt-3 flex items-center justify-between gap-3">
                                            <div class="inline-flex items-center rounded-lg border border-ink-900/10">
                                                <button
                                                    type="button"
                                                    class="inline-flex h-11 w-11 items-center justify-center text-ink-700 transition hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 disabled:pointer-events-none disabled:opacity-40"
                                                    x-on:click="decrement(item)"
                                                    :disabled="item.qty <= 1"
                                                    :aria-label="'{{ __('Kurangi') }} ' + item.name"
                                                >
                                                    <x-heroicon-o-minus class="h-4 w-4" />
                                                </button>

                                                <span class="min-w-8 text-center text-sm font-semibold text-ink-900" x-text="item.qty"></span>

                                                <button
                                                    type="button"
                                                    class="inline-flex h-11 w-11 items-center justify-center text-ink-700 transition hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 disabled:pointer-events-none disabled:opacity-40"
                                                    x-on:click="increment(item)"
                                                    :disabled="item.qty >= item.stock"
                                                    :aria-label="'{{ __('Tambah') }} ' + item.name"
                                                >
                                                    <x-heroicon-o-plus class="h-4 w-4" />
                                                </button>
                                            </div>

                                            <p class="text-sm font-semibold text-ink-900" x-text="format(item.price * item.qty)"></p>
                                        </div>
                                    </li>
                                </template>
                            </ul>

                            <div>
                                <label for="catatan_pesanan" class="block text-sm font-medium text-ink-900">
                                    {{ __('Catatan pesanan') }}
                                </label>
                                <textarea
                                    id="catatan_pesanan"
                                    name="catatan_pesanan"
                                    rows="2"
                                    maxlength="500"
                                    x-model="catatan"
                                    class="mt-1 block w-full rounded-lg border border-ink-900/15 bg-surface px-3 py-2 text-sm shadow-sm transition placeholder:text-ink-700/75 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600"
                                    placeholder="{{ __('Opsional, misalnya tanpa sambal.') }}"
                                ></textarea>
                            </div>

                            <fieldset>
                                <legend class="text-sm font-medium text-ink-900">{{ __('Metode pembayaran') }}</legend>

                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($paymentMethods as $method)
                                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-ink-900/15 px-3 py-2 text-sm">
                                            <input
                                                type="radio"
                                                name="metode_bayar"
                                                value="{{ $method->value }}"
                                                x-model="metodeBayar"
                                                @checked($method->value === 'tunai')
                                                class="h-4 w-4 accent-brand-600"
                                            >
                                            {{ $method->label() }}
                                        </label>
                                    @endforeach
                                </div>

                                <p class="mt-2 text-xs text-ink-700">
                                    {{ __('Tunai dibayar di kasir. Midtrans membuka popup QRIS, VA, e-wallet, atau kartu.') }}
                                </p>
                            </fieldset>

                            <div class="flex items-center justify-between border-t border-ink-900/10 pt-4">
                                <span class="text-sm font-medium text-ink-700">{{ __('Total') }}</span>
                                <span class="font-display text-lg font-semibold text-ink-900" x-text="format(total)"></span>
                            </div>
                        </div>

                        <div class="mt-4">
                            <x-button type="submit" class="w-full" x-bind:disabled="! isValid()">
                                {{ __('Konfirmasi & Buat Pesanan') }}
                            </x-button>
                        </div>
                    </x-card>
                </form>
            </aside>
        </div>
    </div>
</x-layouts.app>
