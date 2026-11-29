<x-layouts.guest title="Beranda" max-width="2xl">
    <div class="text-center">
        <x-badge color="brand">Sistem Informasi Kantin Kampus</x-badge>

        <h1 class="mt-4 font-display text-3xl font-semibold leading-tight sm:text-4xl">
            Pesan makanan kantin tanpa antre dan tanpa tertukar
        </h1>

        <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-ink-700 sm:text-base">
            Satu alur untuk pesanan online dan walk-in, stok yang berkurang otomatis,
            status pesanan yang jelas, dan laporan penjualan yang akurat.
        </p>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <x-card>
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-100 text-brand-700">
                <x-heroicon-o-book-open class="h-5 w-5" />
            </span>
            <h2 class="mt-3 font-display text-base font-semibold">Katalog &amp; Stok</h2>
            <p class="mt-1 text-sm text-ink-700">Menu aktif dengan harga dan sisa stok terkini.</p>
        </x-card>

        <x-card>
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-success-100 text-success-700">
                <x-heroicon-o-check-badge class="h-5 w-5" />
            </span>
            <h2 class="mt-3 font-display text-base font-semibold">Status Jelas</h2>
            <p class="mt-1 text-sm text-ink-700">Menunggu, diproses, siap diambil, hingga selesai.</p>
        </x-card>

        <x-card>
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-warning-100 text-warning-700">
                <x-heroicon-o-chart-bar class="h-5 w-5" />
            </span>
            <h2 class="mt-3 font-display text-base font-semibold">Laporan Akurat</h2>
            <p class="mt-1 text-sm text-ink-700">Rekap pendapatan dan menu terlaris per periode.</p>
        </x-card>
    </div>

    <div class="mt-8 flex flex-wrap items-center justify-center gap-2">
        <x-badge color="neutral">Laravel 13</x-badge>
        <x-badge color="neutral">MySQL 8.4</x-badge>
        <x-badge color="neutral">Tailwind CSS 4</x-badge>
        <x-badge color="neutral">Alpine.js 3</x-badge>
    </div>

    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        <x-button :href="route('login')">
            <x-heroicon-o-arrow-right-on-rectangle class="h-4 w-4" />
            Masuk
        </x-button>

        <x-button :href="url('/styleguide')" variant="secondary">
            <x-heroicon-o-swatch class="h-4 w-4" />
            Lihat komponen UI
        </x-button>
    </div>

    <p class="mt-4 text-center text-xs text-ink-700">
        Akun demo: <span class="font-semibold">pemesan</span> / <span class="font-semibold">password</span>
    </p>
</x-layouts.guest>
