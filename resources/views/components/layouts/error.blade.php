@props(['title' => __('Terjadi kesalahan'), 'code' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code ? $code.' · ' : '' }}{{ $title }} · Kantin Kita</title>
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-ink-50 px-4 py-10 font-sans text-ink-900 antialiased">
    <main class="w-full max-w-md text-center">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                <x-heroicon-o-shopping-bag class="h-5 w-5" />
            </span>
            <span class="font-display text-lg font-semibold">Kantin Kita</span>
        </a>

        <div class="mt-8 rounded-card border border-ink-900/10 bg-surface p-8 shadow-card">
            @if ($code)
                <p class="font-display text-5xl font-semibold text-brand-600">{{ $code }}</p>
            @endif

            <h1 class="mt-2 font-display text-2xl font-semibold">{{ $title }}</h1>

            <div class="mt-2 text-sm text-ink-700">
                {{ $slot }}
            </div>

            <x-button href="{{ url('/') }}" class="mt-6">
                <x-heroicon-o-home class="h-4 w-4" />
                {{ __('Kembali ke beranda') }}
            </x-button>
        </div>
    </main>
</body>
</html>
