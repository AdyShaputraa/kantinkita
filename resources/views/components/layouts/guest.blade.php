@props(['title' => null, 'maxWidth' => 'md'])

@php
    $width = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        '2xl' => 'max-w-5xl',
        default => 'max-w-md',
    };
@endphp

<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · Kantin Kita' : 'Kantin Kita' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-ink-50 font-sans text-ink-900 antialiased">
    <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                    <x-heroicon-o-shopping-bag class="h-5 w-5" />
                </span>
                <span class="leading-tight">
                    <span class="block font-display text-lg font-semibold">Kantin Kita</span>
                    <span class="block text-xs text-ink-700">Kantin Kampus</span>
                </span>
            </a>

            <span class="hidden rounded-full bg-white px-3 py-1 text-xs font-semibold text-ink-700 ring-1 ring-ink-900/10 sm:inline">
                UTS Pemrograman Web
            </span>
        </header>

        <main class="flex flex-1 flex-col justify-center py-10">
            <div class="mx-auto w-full {{ $width }}">
                {{ $slot }}
            </div>
        </main>

        <footer class="border-t border-ink-900/10 pt-4 text-center text-xs text-ink-700 sm:text-left">
            Kantin Kita &middot; Teknik Informatika &middot; Universitas Adhiraja Reswara Sanjaya
        </footer>
    </div>
</body>
</html>
