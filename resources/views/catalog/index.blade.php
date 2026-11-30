@php
    $categoryOptions = collect($categories)
        ->mapWithKeys(fn ($category) => [$category->value => $category->label()])
        ->all();
@endphp

<x-layouts.app :title="__('Katalog Menu')">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Katalog Menu') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Daftar menu aktif, harga, dan sisa stok.') }}</p>
        </div>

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
                                        data-menu-price="{{ $menu->harga }}"
                                        data-menu-stock="{{ $menu->stok }}"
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
</x-layouts.app>
