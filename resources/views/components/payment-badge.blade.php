@props(['status' => null])

@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;

    [$label, $color] = match ($value) {
        'lunas' => [__('Lunas'), 'success'],
        'dibatalkan' => [__('Dibatalkan'), 'danger'],
        'menunggu' => [__('Menunggu'), 'warning'],
        default => [__('Belum tercatat'), 'neutral'],
    };
@endphp

<x-badge :color="$color" {{ $attributes }}>{{ $label }}</x-badge>
