<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kantin Kita</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-ink-50 font-sans text-ink-900 antialiased">
    <div class="mx-auto flex min-h-screen max-w-5xl flex-col px-6 py-10">
        <header class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                    <x-heroicon-o-shopping-bag class="h-5 w-5" />
                </span>
                <span class="font-display text-xl font-semibold">Kantin Kita</span>
            </div>
            <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-800">
                Bootstrap selesai
            </span>
        </header>

        <main class="flex flex-1 flex-col justify-center py-16" x-data="{ count: 0 }">
            <p class="text-sm font-semibold uppercase tracking-widest text-brand-700">UTS Pemrograman Web</p>
            <h1 class="mt-3 max-w-2xl font-display text-4xl font-semibold leading-tight sm:text-5xl">
                Sistem Informasi Pemesanan Makanan Kantin Kampus
            </h1>
            <p class="mt-4 max-w-xl text-base leading-relaxed text-ink-700">
                Kerangka aplikasi Laravel 13 sudah berjalan di Docker. Halaman ini memverifikasi Blade,
                Tailwind CSS 4, Alpine.js, Heroicons, dan font Plus Jakarta Sans + Fraunces.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700"
                    @click="count++"
                >
                    <x-heroicon-o-plus class="h-4 w-4" />
                    Uji Alpine (<span x-text="count">0</span>)
                </button>
                <a
                    href="/up"
                    class="inline-flex items-center gap-2 rounded-lg border border-ink-900/15 bg-white px-4 py-2 text-sm font-semibold transition hover:border-ink-900/30"
                >
                    <x-heroicon-o-heart class="h-4 w-4" />
                    Health check
                </a>
            </div>

            <dl class="mt-12 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-ink-900/10 bg-white p-5">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-ink-700">Laravel</dt>
                    <dd class="mt-1 font-display text-2xl font-semibold">{{ app()->version() }}</dd>
                </div>
                <div class="rounded-xl border border-ink-900/10 bg-white p-5">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-ink-700">PHP</dt>
                    <dd class="mt-1 font-display text-2xl font-semibold">{{ PHP_VERSION }}</dd>
                </div>
                <div class="rounded-xl border border-ink-900/10 bg-white p-5">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-ink-700">Environment</dt>
                    <dd class="mt-1 font-display text-2xl font-semibold">{{ app()->environment() }}</dd>
                </div>
            </dl>

            <p class="mt-6 text-sm text-ink-700">
                Contoh format:
                <strong>{{ rupiah(15000) }}</strong>
                &middot; Waktu lokal:
                <strong>{{ local_time(now()) }}</strong> WIB
                <span class="text-ink-700/50">(UTC {{ now()->format('H:i') }})</span>
            </p>
        </main>

        <footer class="border-t border-ink-900/10 pt-6 text-sm text-ink-700">
            Kantin Kita &middot; Teknik Informatika &middot; Universitas Adhiraja Reswara Sanjaya
        </footer>
    </div>
</body>
</html>
