@props(['type' => 'success'])

@php
    [$classes, $icon] = match ($type) {
        'error' => ['border-danger-600/20 bg-danger-50 text-danger-700', 'heroicon-o-x-circle'],
        'warning' => ['border-warning-600/20 bg-warning-50 text-warning-700', 'heroicon-o-exclamation-triangle'],
        'info' => ['border-brand-600/20 bg-accent-soft text-accent-soft-text', 'heroicon-o-information-circle'],
        default => ['border-success-600/20 bg-success-50 text-success-700', 'heroicon-o-check-circle'],
    };
@endphp

<div role="alert" {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border px-4 py-3 text-sm {$classes}"]) }}>
    <x-dynamic-component :component="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
    <div class="flex-1">{{ $slot }}</div>
</div>
