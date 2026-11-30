@props(['panelAlign' => 'right'])

<details
    class="relative"
    x-on:click.outside="$el.open = false"
    x-on:keydown.escape="$el.open = false"
>
    <summary
        class="flex min-h-11 min-w-11 cursor-pointer list-none items-center justify-center gap-1.5 rounded-lg px-2 py-2 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 [&::-webkit-details-marker]:hidden"
        aria-label="{{ __('Ubah tema') }}"
        title="{{ __('Ubah tema') }}"
    >
        <x-heroicon-o-sun class="h-5 w-5 dark:hidden" />
        <x-heroicon-o-moon class="hidden h-5 w-5 dark:block" />
    </summary>

    <div @class([
        'absolute z-30 mt-2 w-44 rounded-card border border-ink-900/10 bg-surface p-1 shadow-card',
        'right-0' => $panelAlign === 'right',
        'left-1/2 -translate-x-1/2' => $panelAlign === 'center',
    ])>
        <button
            type="button"
            x-on:click="$store.theme.set('light'); $el.closest('details').open = false"
            class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
        >
            <x-heroicon-o-sun class="h-4 w-4" />
            {{ __('Terang') }}
        </button>

        <button
            type="button"
            x-on:click="$store.theme.set('dark'); $el.closest('details').open = false"
            class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
        >
            <x-heroicon-o-moon class="h-4 w-4" />
            {{ __('Gelap') }}
        </button>

        <button
            type="button"
            x-on:click="$store.theme.set('system'); $el.closest('details').open = false"
            class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
        >
            <x-heroicon-o-computer-desktop class="h-4 w-4" />
            {{ __('Ikuti sistem') }}
        </button>
    </div>
</details>
