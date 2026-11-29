@php
    $isEdit = isset($menu);
    $categoryOptions = collect($categories)
        ->mapWithKeys(fn ($category) => [$category->value => $category->label()])
        ->all();
    $selectedCategory = old('kategori', $menu->kategori->value ?? null);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('kasir.menus.update', $menu) : route('kasir.menus.store') }}"
    class="space-y-5"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <x-input
        :label="__('Nama menu')"
        name="nama_menu"
        :value="$menu->nama_menu ?? null"
        :placeholder="__('Contoh: Nasi Goreng Ayam')"
        required
        autofocus
    />

    <div class="grid gap-5 sm:grid-cols-3">
        <x-select
            :label="__('Kategori')"
            name="kategori"
            :options="$categoryOptions"
            :selected="$selectedCategory"
            :placeholder="__('Pilih kategori')"
            required
        />

        <x-input
            :label="__('Harga (Rp)')"
            name="harga"
            type="number"
            min="1"
            step="any"
            :value="isset($menu) ? (float) $menu->harga : null"
            placeholder="15000"
            required
        />

        <x-input
            :label="__('Stok')"
            name="stok"
            type="number"
            min="0"
            step="1"
            :value="$menu->stok ?? 0"
            :hint="__('Jumlah porsi yang tersedia.')"
            required
        />
    </div>

    <label class="flex items-start gap-3 rounded-lg border border-ink-900/10 bg-ink-50 px-4 py-3">
        <input type="hidden" name="aktif" value="0">
        <input
            type="checkbox"
            name="aktif"
            value="1"
            class="mt-0.5 h-4 w-4 rounded border-ink-900/20 text-brand-600 focus:ring-brand-500"
            @checked(old('aktif', $menu->aktif ?? true))
        >
        <span>
            <span class="block text-sm font-medium text-ink-900">{{ __('Tampilkan di katalog') }}</span>
            <span class="mt-0.5 block text-xs text-ink-700">
                {{ __('Menu nonaktif tetap tersimpan dan bisa diaktifkan lagi.') }}
            </span>
        </span>
    </label>

    <div class="flex flex-wrap items-center gap-3">
        <x-button type="submit">
            {{ $isEdit ? __('Simpan Perubahan') : __('Tambah Menu') }}
        </x-button>

        <x-button href="{{ route('kasir.menus.index') }}" variant="ghost">{{ __('Batal') }}</x-button>
    </div>
</form>
