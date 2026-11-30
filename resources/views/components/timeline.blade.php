@props(['items' => []])

@php
    $dots = [
        'done' => 'bg-success-600',
        'current' => 'bg-brand-600',
        'cancelled' => 'bg-danger-600',
        'pending' => 'bg-ink-900/20',
    ];
@endphp

<ol {{ $attributes->merge(['class' => 'relative space-y-5 border-s border-ink-900/10 ps-5']) }} data-timeline>
    @forelse ($items as $item)
        <li class="relative" data-timeline-item data-step-state="{{ $item['state'] ?? 'pending' }}">
            <span
                class="absolute -start-[1.625rem] top-1 h-3 w-3 rounded-full ring-4 ring-surface {{ $dots[$item['state'] ?? 'pending'] ?? $dots['pending'] }}"
                data-timeline-dot
            ></span>

            <p class="text-sm font-semibold text-ink-900">{{ $item['label'] }}</p>

            @if (! empty($item['description']))
                <p class="mt-1 text-xs text-ink-700">{{ $item['description'] }}</p>
            @endif

            <p class="mt-0.5 text-xs text-ink-700">
                {{ $item['time'] }}
                @if (! empty($item['actor']))
                    &middot; {{ $item['actor'] }}
                @endif
            </p>
        </li>
    @empty
        <li class="text-sm text-ink-700">{{ __('Belum ada riwayat.') }}</li>
    @endforelse
</ol>
