@props(['title' => null, 'description' => null, 'padding' => true, 'headingLevel' => 3])

<div {{ $attributes->merge(['class' => 'rounded-card border border-ink-900/10 bg-surface shadow-card']) }}>
    @if ($title || $description)
        <div class="border-b border-ink-900/10 px-5 py-4">
            @if ($title)
                <h{{ $headingLevel }} class="font-display text-lg font-semibold text-ink-900">{{ $title }}</h{{ $headingLevel }}>
            @endif
            @if ($description)
                <p class="mt-1 text-sm text-ink-700">{{ $description }}</p>
            @endif
        </div>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-ink-900/10 px-5 py-4">
            {{ $footer }}
        </div>
    @endisset
</div>
