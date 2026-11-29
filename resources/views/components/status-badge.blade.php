@props(['status' => null])

@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;

    [$label, $color] = match ($value) {
        'menunggu_konfirmasi' => [__('Menunggu Konfirmasi'), 'warning'],
        'diproses' => [__('Diproses'), 'brand'],
        'siap_diambil' => [__('Siap Diambil'), 'success'],
        'selesai' => [__('Selesai'), 'success'],
        'dibatalkan' => [__('Dibatalkan'), 'danger'],
        default => [$value ? ucfirst(str_replace('_', ' ', $value)) : __('Tidak diketahui'), 'neutral'],
    };
@endphp

<x-badge :color="$color" {{ $attributes }}>{{ $label }}</x-badge>
