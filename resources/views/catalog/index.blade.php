<x-layouts.app :title="__('Katalog Menu')">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Katalog Menu') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Daftar menu aktif, harga, dan sisa stok.') }}</p>
        </div>

        <x-card :title="__('Modul dalam pengerjaan')" :description="__('Katalog, pencarian, dan keranjang akan tersedia pada issue #21 dan #22.')">
            <x-empty-state
                icon="heroicon-o-book-open"
                :title="__('Belum ada menu untuk ditampilkan')"
                :description="__('Halaman ini adalah placeholder sementara agar alur login dapat diuji.')"
            />
        </x-card>
    </div>
</x-layouts.app>
