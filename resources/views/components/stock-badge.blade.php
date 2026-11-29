@props(['stock' => 0, 'active' => true])

@if (! $active)
    <x-badge color="neutral" {{ $attributes }}>{{ __('Nonaktif') }}</x-badge>
@elseif ((int) $stock > 0)
    <x-badge color="success" {{ $attributes }}>{{ __('Tersedia') }}</x-badge>
@else
    <x-badge color="danger" {{ $attributes }}>{{ __('Habis') }}</x-badge>
@endif
