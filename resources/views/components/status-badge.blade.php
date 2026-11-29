@props(['status' => null])

@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;

    [$label, $color] = match ($value) {
        'menunggu_konfirmasi' => ['Menunggu Konfirmasi', 'warning'],
        'diproses' => ['Diproses', 'brand'],
        'siap_diambil' => ['Siap Diambil', 'success'],
        'selesai' => ['Selesai', 'success'],
        'dibatalkan' => ['Dibatalkan', 'danger'],
        default => [$value ? ucfirst(str_replace('_', ' ', $value)) : 'Tidak diketahui', 'neutral'],
    };
@endphp

<x-badge :color="$color" {{ $attributes }}>{{ $label }}</x-badge>
