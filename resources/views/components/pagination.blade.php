@props(['paginator' => null])

@if ($paginator && $paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'mt-4 flex justify-center']) }}>
        {{ $paginator->links() }}
    </div>
@endif
