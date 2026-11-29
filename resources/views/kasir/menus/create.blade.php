<x-layouts.app title="Tambah Menu">
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a href="{{ route('kasir.menus.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                <x-heroicon-o-arrow-left class="h-4 w-4" />
                Kembali ke daftar menu
            </a>

            <h1 class="mt-3 font-display text-2xl font-semibold">Tambah Menu</h1>
            <p class="mt-1 text-sm text-ink-700">Isi data menu baru untuk ditampilkan di katalog.</p>
        </div>

        <x-card>
            @include('kasir.menus._form')
        </x-card>
    </div>
</x-layouts.app>
