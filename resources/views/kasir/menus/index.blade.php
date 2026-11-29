@php
    $categoryOptions = collect($categories)
        ->mapWithKeys(fn ($category) => [$category->value => $category->label()])
        ->all();
@endphp

<x-layouts.app :title="__('Menu & Stok')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Menu & Stok') }}</h1>
                <p class="mt-1 text-sm text-ink-700">
                    {{ __('Kelola nama, kategori, harga, stok, dan status tampil menu.') }}
                </p>
            </div>

            <x-button href="{{ route('kasir.menus.create') }}">
                <x-heroicon-o-plus class="h-4 w-4" />
                {{ __('Tambah Menu') }}
            </x-button>
        </div>

        @error('stok')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror

        <x-card :padding="false">
            <form
                method="GET"
                action="{{ route('kasir.menus.index') }}"
                class="grid gap-4 border-b border-ink-900/10 p-5 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_13rem_11rem_auto] xl:items-end"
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

                <x-select
                    :label="__('Status')"
                    name="status"
                    :options="['aktif' => __('Aktif'), 'nonaktif' => __('Nonaktif')]"
                    :selected="$selectedStatus"
                    :placeholder="__('Semua status')"
                />

                <div class="flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary">{{ __('Terapkan') }}</x-button>

                    @if ($hasFilters)
                        <x-button href="{{ route('kasir.menus.index') }}" variant="ghost">{{ __('Reset') }}</x-button>
                    @endif
                </div>
            </form>

            @if ($menus->isEmpty())
                <div class="p-5">
                    <x-empty-state
                        icon="heroicon-o-squares-2x2"
                        :title="__('Menu tidak ditemukan')"
                        :description="__('Ubah filter atau tambahkan menu baru untuk mulai mengisi katalog.')"
                    >
                        <x-slot:action>
                            <x-button href="{{ route('kasir.menus.create') }}" size="sm">
                                <x-heroicon-o-plus class="h-4 w-4" />
                                {{ __('Tambah Menu') }}
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="divide-y divide-ink-900/10 md:hidden">
                    @foreach ($menus as $menu)
                        <div class="space-y-4 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-ink-900">{{ $menu->nama_menu }}</p>
                                    <p class="mt-0.5 text-xs text-ink-700">{{ $menu->kategori->label() }}</p>
                                </div>
                                <x-stock-badge :stock="$menu->stok" :active="$menu->aktif" />
                            </div>

                            <dl class="text-sm">
                                <div>
                                    <dt class="text-xs text-ink-700">{{ __('Harga') }}</dt>
                                    <dd class="mt-0.5 font-medium text-ink-900">{{ rupiah($menu->harga) }}</dd>
                                </div>
                            </dl>

                            <x-stock-form :menu="$menu" id-prefix="mobile" wide />

                            <div class="flex flex-wrap gap-2">
                                <x-button
                                    href="{{ route('kasir.menus.edit', $menu) }}"
                                    size="sm"
                                    variant="ghost"
                                    class="flex-1"
                                >
                                    {{ __('Ubah') }}
                                </x-button>

                                <form method="POST" action="{{ route('kasir.menus.status', $menu) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')

                                    <x-button
                                        type="submit"
                                        size="sm"
                                        :variant="$menu->aktif ? 'secondary' : 'primary'"
                                        class="w-full"
                                    >
                                        {{ $menu->aktif ? __('Nonaktifkan') : __('Aktifkan') }}
                                    </x-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-ink-900/10 text-sm">
                        <thead class="bg-ink-50 text-left text-xs font-semibold text-ink-700">
                            <tr>
                                <th scope="col" class="px-5 py-3">{{ __('Menu') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('Harga') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('Stok') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('Status') }}</th>
                                <th scope="col" class="px-5 py-3 text-right">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-900/10">
                            @foreach ($menus as $menu)
                                <tr class="align-top">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-ink-900">{{ $menu->nama_menu }}</p>
                                        <p class="mt-0.5 text-xs text-ink-700">{{ $menu->kategori->label() }}</p>
                                    </td>
                                    <td class="px-5 py-4 font-medium text-ink-900">{{ rupiah($menu->harga) }}</td>
                                    <td class="px-5 py-4">
                                        <x-stock-form :menu="$menu" id-prefix="desktop" />
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-stock-badge :stock="$menu->stok" :active="$menu->aktif" />
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <x-button
                                                href="{{ route('kasir.menus.edit', $menu) }}"
                                                size="sm"
                                                variant="ghost"
                                            >
                                                {{ __('Ubah') }}
                                            </x-button>

                                            <form method="POST" action="{{ route('kasir.menus.status', $menu) }}">
                                                @csrf
                                                @method('PATCH')

                                                <x-button
                                                    type="submit"
                                                    size="sm"
                                                    :variant="$menu->aktif ? 'secondary' : 'primary'"
                                                >
                                                    {{ $menu->aktif ? __('Nonaktifkan') : __('Aktifkan') }}
                                                </x-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-900/10 px-5 py-4">
                    <p class="text-xs text-ink-700">
                        {{ __('Menampilkan :first-:last dari :total menu', ['first' => $menus->firstItem(), 'last' => $menus->lastItem(), 'total' => $menus->total()]) }}
                    </p>

                    <x-pagination :paginator="$menus" always class="w-full sm:w-auto" />
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
