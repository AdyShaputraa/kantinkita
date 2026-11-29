@props(['color' => 'neutral'])

@php
    $classes = match ($color) {
        'brand' => 'bg-accent-soft text-accent-soft-text',
        'success' => 'bg-success-100 text-success-700',
        'warning' => 'bg-warning-100 text-warning-700',
        'danger' => 'bg-danger-100 text-danger-700',
        default => 'bg-ink-100 text-ink-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>
    {{ $slot }}
</span>
