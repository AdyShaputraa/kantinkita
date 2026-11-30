<x-layouts.app :title="__('Pesanan Walk-in')">
    <div
        class="space-y-6"
        x-data="cart({ locale: '{{ app()->getLocale() }}' })"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Pesanan Walk-in') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Buat pesanan pelanggan tanpa akun.') }}</p>
            </div>

            <x-button href="{{ route('kasir.orders.index') }}" variant="ghost">
                <x-heroicon-o-arrow-left class="h-4 w-4" />
                {{ __('Kembali ke antrean') }}
            </x-button>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <x-card :padding="false">
                <div x-data="{ q: '', kategoriFilter: '' }">
                    <div class="grid gap-3 border-b border-ink-900/10 p-4 sm:grid-cols-[minmax(0,1fr)_14rem] sm:items-end sm:p-5">
                        <div>
                            <label for="walkin-search" class="block text-sm font-medium text-ink-900">
                                {{ __('Cari menu') }}
                            </label>
                            <input
                                id="walkin-search"
                                type="search"
                                x-model="q"
                                placeholder="{{ __('Nama menu') }}"
                                class="mt-1 block min-h-11 w-full rounded-lg border border-ink-900/15 bg-surface px-3 py-2 text-sm shadow-sm transition placeholder:text-ink-700/75 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600"
                            >
                        </div>

                        <div>
                            <label for="walkin-category" class="block text-sm font-medium text-ink-900">
                                {{ __('Kategori') }}
                            </label>
                            <select
                                id="walkin-category"
                                x-model="kategoriFilter"
                                class="mt-1 block min-h-11 w-full rounded-lg border border-ink-900/15 bg-surface px-3 py-2 text-sm shadow-sm transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600"
                            >
                                <option value="">{{ __('Semua kategori') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if ($menus->isEmpty())
                        <div class="p-4 sm:p-5">
                            <x-empty-state
                                icon="heroicon-o-book-open"
                                :title="__('Belum ada menu aktif untuk ditampilkan.')"
                            />
                        </div>
                    @else
                        <div class="max-h-[32rem] divide-y divide-ink-900/10 overflow-y-auto">
                            @foreach ($menus as $menu)
                                <div
                                    class="flex flex-wrap items-center gap-3 px-4 py-3 sm:px-5"
                                    data-name="{{ $menu->nama_menu }}"
                                    data-kategori="{{ $menu->kategori->value }}"
                                    x-show="(q === '' || $el.dataset.name.toLowerCase().includes(q.toLowerCase())) && (kategoriFilter === '' || $el.dataset.kategori === kategoriFilter)"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-sm font-semibold text-ink-900">{{ $menu->nama_menu }}</p>
                                        <p class="mt-0.5 text-xs text-ink-700">
                                            {{ $menu->kategori->label() }} &middot; {{ rupiah($menu->harga) }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                        <span class="text-xs text-ink-700">{{ __('Stok') }}: {{ $menu->stok }}</span>
                                        <x-stock-badge :stock="$menu->stok" :active="$menu->aktif" />

                                        <x-button
                                            type="button"
                                            size="sm"
                                            :disabled="$menu->stok === 0"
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
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-card>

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
                    action="{{ route('kasir.orders.walk-in.store') }}"
                    x-on:submit="if (! isValid()) { $event.preventDefault(); }"
                >
                    @csrf

                    <x-card :title="__('Keranjang')" :heading-level="2">
                        <x-input
                            :label="__('Nama pelanggan')"
                            name="nama_pemesan"
                            :value="old('nama_pemesan')"
                            required
                            maxlength="100"
                        />

                        <div class="mt-4" x-show="items.length === 0">
                            <x-empty-state
                                icon="heroicon-o-shopping-cart"
                                :title="__('Keranjang masih kosong')"
                                :description="__('Pilih menu lalu tambahkan ke keranjang.')"
                                :heading-level="3"
                                class="border-0 bg-transparent px-0 py-4"
                            />
                        </div>

                        <div x-show="items.length > 0" x-cloak class="mt-4 space-y-4">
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
                                    class="mt-1 block min-h-11 w-full rounded-lg border border-ink-900/15 bg-surface px-3 py-2 text-sm shadow-sm transition placeholder:text-ink-700/75 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600"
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
                            </fieldset>

                            <div class="flex items-center justify-between border-t border-ink-900/10 pt-4">
                                <span class="text-sm font-medium text-ink-700">{{ __('Total') }}</span>
                                <span class="font-display text-lg font-semibold text-ink-900" x-text="format(total)"></span>
                            </div>
                        </div>

                        <div class="mt-4">
                            <x-button type="submit" class="w-full" x-bind:disabled="! isValid()">
                                {{ __('Simpan Pesanan') }}
                            </x-button>
                        </div>
                    </x-card>
                </form>
            </aside>
        </div>
    </div>
</x-layouts.app>
