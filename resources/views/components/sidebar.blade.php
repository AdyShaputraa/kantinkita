@props(['items' => [], 'collapsible' => false])

<div class="flex h-full flex-col gap-6 p-4">
    <a
        href="{{ url('/') }}"
        class="flex items-center gap-3 rounded-lg px-1 py-1"
        aria-label="{{ __('Kantin Kita') }} {{ __('Kantin Kampus') }}"
        @if ($collapsible) x-bind:class="sidebarCollapsed ? 'justify-center px-0' : ''" @endif
    >
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white">
            <x-heroicon-o-shopping-bag class="h-5 w-5" />
        </span>
        <span class="leading-tight" @if ($collapsible) x-show="!sidebarCollapsed" @endif>
            <span class="block font-display text-lg font-semibold text-ink-900">{{ __('Kantin Kita') }}</span>
            <span class="block text-xs text-ink-700">{{ __('Kantin Kampus') }}</span>
        </span>
    </a>

    <div class="flex-1 overflow-y-auto">
        <x-nav-list :items="$items" :collapsible="$collapsible" />
    </div>
</div>
