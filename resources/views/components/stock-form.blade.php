@props(['menu', 'idPrefix' => 'menu', 'wide' => false])

@php
    $inputId = $idPrefix.'-stok-'.$menu->id;
@endphp

<form
    method="POST"
    action="{{ route('kasir.menus.stock', $menu) }}"
    {{ $attributes->merge(['class' => 'flex items-end gap-2']) }}
>
    @csrf
    @method('PATCH')

    <div class="{{ $wide ? 'min-w-0 flex-1' : '' }}">
        <label for="{{ $inputId }}" class="{{ $wide ? 'block text-xs font-medium text-ink-700' : 'sr-only' }}">
            {{ __('Stok') }}<span class="sr-only"> {{ $menu->nama_menu }}</span>
        </label>

        <div class="{{ $wide ? 'mt-1 flex items-center gap-2' : 'flex items-center gap-2' }}">
            <input
                id="{{ $inputId }}"
                name="stok"
                type="number"
                min="0"
                step="1"
                required
                value="{{ $menu->stok }}"
                class="{{ $wide ? 'min-h-11 w-full' : 'min-h-11 w-20' }} rounded-lg border border-ink-900/15 bg-surface px-2.5 py-2 text-sm shadow-sm transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600"
            >
            <span class="text-xs text-ink-700">{{ __('porsi') }}</span>
        </div>
    </div>

    <x-button type="submit" size="sm" variant="secondary">{{ __('Simpan') }}</x-button>
</form>
