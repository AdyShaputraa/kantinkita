@props(['paginator' => null, 'always' => false])

@if ($paginator && ($paginator->hasPages() || $always))
    <div {{ $attributes->merge(['class' => 'flex justify-center']) }}>
        @if ($paginator->hasPages())
            {{ $paginator->links() }}
        @else
            <p class="text-xs text-ink-700">{{ __('Halaman 1 dari 1') }}</p>
        @endif
    </div>
@endif
