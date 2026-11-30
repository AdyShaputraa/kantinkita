@props(['name', 'title' => null, 'maxWidth' => 'md'])

@php
    $width = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        default => 'max-w-md',
    };
@endphp

<div
    x-data="{ open: false }"
    x-on:open-modal-{{ $name }}.window="open = true"
    x-on:close-modal-{{ $name }}.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-label="{{ $title }}" @endif
>
    <div class="absolute inset-0 bg-black/50" x-on:click="open = false" aria-hidden="true"></div>

    <div class="relative w-full {{ $width }} rounded-card bg-surface shadow-xl" x-on:click.stop>
        <div class="flex items-start justify-between gap-4 border-b border-ink-900/10 px-5 py-4">
            <h2 class="font-display text-lg font-semibold text-ink-900">{{ $title }}</h2>

            <button
                type="button"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg p-1 text-ink-700 transition hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                x-on:click="open = false"
                aria-label="{{ __('Tutup') }}"
            >
                <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
        </div>

        <div class="px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex flex-wrap justify-end gap-2 border-t border-ink-900/10 px-5 py-4">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
