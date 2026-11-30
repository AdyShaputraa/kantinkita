@props(['icon' => 'heroicon-o-inbox', 'title' => __('Belum ada data'), 'description' => null, 'headingLevel' => 2])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-card border border-dashed border-ink-900/15 bg-surface px-6 py-10 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-ink-100 text-ink-700">
        <x-dynamic-component :component="$icon" class="h-6 w-6" />
    </span>

    @if ($headingLevel === 2)
        <h2 class="mt-4 font-display text-lg font-semibold text-ink-900">{{ $title }}</h2>
    @else
        <h3 class="mt-4 font-display text-lg font-semibold text-ink-900">{{ $title }}</h3>
    @endif

    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-700">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
