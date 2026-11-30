@props(['paginator' => null, 'always' => false])

@if ($paginator && ($paginator->hasPages() || $always))
    @php
        $pageLinks = $paginator->linkCollection()->slice(1, -1);
    @endphp

    <nav
        {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-center gap-1 sm:gap-1.5']) }}
        aria-label="{{ __('Navigasi halaman') }}"
    >
        @if ($paginator->onFirstPage())
            <span
                class="inline-flex min-h-11 min-w-11 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-ink-900/10 px-2.5 py-2 text-sm font-semibold text-ink-700/50 sm:px-3"
                aria-disabled="true"
                aria-label="{{ __('Sebelumnya') }}"
            >
                <x-heroicon-o-chevron-left class="h-4 w-4" />
                <span class="hidden sm:inline">{{ __('Sebelumnya') }}</span>
            </span>
        @else
            <a
                href="{{ $paginator->previousPageUrl() }}"
                rel="prev"
                aria-label="{{ __('Sebelumnya') }}"
                class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-lg border border-ink-900/10 px-2.5 py-2 text-sm font-semibold text-ink-700 transition hover:bg-ink-900/5 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 sm:px-3"
            >
                <x-heroicon-o-chevron-left class="h-4 w-4" />
                <span class="hidden sm:inline">{{ __('Sebelumnya') }}</span>
            </a>
        @endif

        @foreach ($pageLinks as $link)
            @if ($link['url'] === null)
                <span class="inline-flex min-h-11 min-w-11 items-center justify-center px-1 text-sm text-ink-700" aria-hidden="true">
                    {{ $link['label'] }}
                </span>
            @elseif ($link['active'])
                <span
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg bg-brand-700 px-2.5 text-sm font-semibold text-white sm:px-3"
                    aria-current="page"
                    aria-label="{{ __('Halaman :page', ['page' => $link['label']]) }}"
                >
                    {{ $link['label'] }}
                </span>
            @else
                <a
                    href="{{ $link['url'] }}"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-ink-900/10 px-2.5 text-sm font-semibold text-ink-700 transition hover:bg-ink-900/5 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 sm:px-3"
                    aria-label="{{ __('Halaman :page', ['page' => $link['label']]) }}"
                >
                    {{ $link['label'] }}
                </a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a
                href="{{ $paginator->nextPageUrl() }}"
                rel="next"
                aria-label="{{ __('Berikutnya') }}"
                class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-lg border border-ink-900/10 px-2.5 py-2 text-sm font-semibold text-ink-700 transition hover:bg-ink-900/5 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 sm:px-3"
            >
                <span class="hidden sm:inline">{{ __('Berikutnya') }}</span>
                <x-heroicon-o-chevron-right class="h-4 w-4" />
            </a>
        @else
            <span
                class="inline-flex min-h-11 min-w-11 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-ink-900/10 px-2.5 py-2 text-sm font-semibold text-ink-700/50 sm:px-3"
                aria-disabled="true"
                aria-label="{{ __('Berikutnya') }}"
            >
                <span class="hidden sm:inline">{{ __('Berikutnya') }}</span>
                <x-heroicon-o-chevron-right class="h-4 w-4" />
            </span>
        @endif
    </nav>
@endif
