@props(['title' => null, 'mediaFirst' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Kantin Kita, sistem pemesanan makanan kantin kampus untuk pesanan online, walk-in, pembayaran, dan pelacakan status.') }}">
    <title>{{ $title ? $title.' · Kantin Kita' : 'Kantin Kita' }}</title>
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-ink-100 font-sans text-ink-900 antialiased" x-data="{}">
    <div class="min-h-screen lg:grid lg:grid-cols-5">
        <div class="flex min-h-screen flex-col bg-ink-100 px-5 py-8 sm:px-8 lg:col-span-3 lg:px-12 xl:px-20 {{ $mediaFirst ? 'lg:order-2' : '' }}">
            <main class="flex flex-1 items-center justify-center py-5">
                <div class="w-full max-w-md">
                    <a href="{{ url('/') }}" class="mx-auto flex w-fit items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                            <x-heroicon-o-shopping-bag class="h-5 w-5" />
                        </span>
                        <span class="leading-tight">
                            <span class="block font-display text-lg font-semibold">{{ __('Kantin Kita') }}</span>
                            <span class="block text-xs text-ink-700">{{ __('Kantin Kampus') }}</span>
                        </span>
                    </a>

                    <div class="mt-8 rounded-card border border-ink-900/10 bg-surface p-6 shadow-card">
                        <div class="mb-6 flex items-center justify-center gap-2">
                            <x-theme-switcher panel-align="center" />
                            <span class="h-5 w-px bg-ink-900/10" aria-hidden="true"></span>
                            <x-language-switcher panel-align="center" />
                        </div>

                        {{ $slot }}
                    </div>
                </div>
            </main>

            <footer class="pt-3 text-center text-xs text-ink-700">
                Kantin Kita &middot; Teknik Informatika &middot; Universitas Adhiraja Reswara Sanjaya
            </footer>
        </div>

        <aside class="relative hidden lg:col-span-2 lg:block {{ $mediaFirst ? 'lg:order-1' : '' }}">
            <div class="lg:sticky lg:top-0 lg:h-screen">
                {{ $media }}
            </div>
        </aside>
    </div>
</body>
</html>
