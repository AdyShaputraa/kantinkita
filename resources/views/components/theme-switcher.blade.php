<div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
    <button
        type="button"
        x-on:click="open = !open"
        x-bind:aria-expanded="open"
        aria-haspopup="menu"
        aria-label="Ubah tema"
        class="rounded-lg p-2 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
    >
        <x-heroicon-o-sun class="h-5 w-5 dark:hidden" />
        <x-heroicon-o-moon class="hidden h-5 w-5 dark:block" />
    </button>

    <div
        x-cloak
        x-show="open"
        x-on:click.outside="open = false"
        x-transition.origin.top.right
        role="menu"
        aria-label="Pilih tema"
        class="absolute right-0 z-30 mt-2 w-44 rounded-card border border-ink-900/10 bg-surface p-1 shadow-card"
    >
        <button
            type="button"
            role="menuitemradio"
            x-bind:aria-checked="$store.theme.value === 'light'"
            x-on:click="$store.theme.set('light'); open = false"
            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
        >
            <x-heroicon-o-sun class="h-4 w-4" />
            Terang
            <x-heroicon-o-check class="ml-auto h-4 w-4 text-link" x-show="$store.theme.value === 'light'" />
        </button>

        <button
            type="button"
            role="menuitemradio"
            x-bind:aria-checked="$store.theme.value === 'dark'"
            x-on:click="$store.theme.set('dark'); open = false"
            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
        >
            <x-heroicon-o-moon class="h-4 w-4" />
            Gelap
            <x-heroicon-o-check class="ml-auto h-4 w-4 text-link" x-show="$store.theme.value === 'dark'" />
        </button>

        <button
            type="button"
            role="menuitemradio"
            x-bind:aria-checked="$store.theme.value === 'system'"
            x-on:click="$store.theme.set('system'); open = false"
            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
        >
            <x-heroicon-o-computer-desktop class="h-4 w-4" />
            Ikuti sistem
            <x-heroicon-o-check class="ml-auto h-4 w-4 text-link" x-show="$store.theme.value === 'system'" />
        </button>
    </div>
</div>
