@props(['items' => []])

<nav class="space-y-1" aria-label="{{ __('Navigasi utama') }}">
    @forelse ($items as $item)
        <a
            href="{{ url($item['path']) }}"
            @class([
                'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                'bg-accent-soft text-link' => request()->is($item['active']),
                'text-ink-700 hover:bg-ink-900/5 hover:text-ink-900' => ! request()->is($item['active']),
            ])
            @if (request()->is($item['active'])) aria-current="page" @endif
        >
            <x-dynamic-component :component="$item['icon']" class="h-5 w-5 shrink-0" />
            {{ $item['label'] }}
        </a>
    @empty
        <p class="px-3 py-2 text-sm text-ink-700">{{ __('Belum ada menu untuk peran ini.') }}</p>
    @endforelse
</nav>
