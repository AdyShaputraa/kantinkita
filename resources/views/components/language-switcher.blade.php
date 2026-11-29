@props(['compact' => false])

<details
    class="relative"
    x-on:click.outside="$el.open = false"
    x-on:keydown.escape="$el.open = false"
>
    <summary
        class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg px-2 py-2 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 [&::-webkit-details-marker]:hidden"
        aria-label="{{ __('Ubah bahasa') }}: {{ strtoupper(app()->getLocale()) }}"
    >
        <x-heroicon-o-language class="h-5 w-5" />
        <span class="text-xs font-semibold uppercase">{{ app()->getLocale() }}</span>
        <x-heroicon-o-chevron-down class="h-3.5 w-3.5" />
    </summary>

    <div class="absolute right-0 z-30 mt-2 w-40 rounded-card border border-ink-900/10 bg-surface p-1 shadow-card">
        <form method="POST" action="{{ route('locale.update') }}">
            @csrf
            <input type="hidden" name="locale" value="id">

            <button
                type="submit"
                lang="id"
                @if (app()->getLocale() === 'id') aria-current="true" @endif
                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
            >
                Indonesia
            </button>
        </form>

        <form method="POST" action="{{ route('locale.update') }}">
            @csrf
            <input type="hidden" name="locale" value="en">

            <button
                type="submit"
                lang="en"
                @if (app()->getLocale() === 'en') aria-current="true" @endif
                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900"
            >
                English
            </button>
        </form>
    </div>
</details>
