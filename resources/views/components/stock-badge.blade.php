@props(['stock' => 0, 'active' => true])

@if (! $active)
    <x-badge color="neutral" {{ $attributes }}>Nonaktif</x-badge>
@elseif ((int) $stock > 0)
    <x-badge color="success" {{ $attributes }}>Tersedia</x-badge>
@else
    <x-badge color="danger" {{ $attributes }}>Habis</x-badge>
@endif
