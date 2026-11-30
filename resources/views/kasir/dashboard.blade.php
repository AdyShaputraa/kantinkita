<x-layouts.app :title="__('Dashboard Kasir')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Dashboard Kasir') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Ringkasan operasional dan antrean pesanan hari ini.') }}</p>
            </div>

            <x-button href="{{ route('kasir.orders.walk-in.create') }}">
                <x-heroicon-o-plus class="h-4 w-4" />
                {{ __('Input Pesanan Walk-in') }}
            </x-button>
        </div>

        <x-card :title="__('Modul dalam pengerjaan')" :description="__('Dashboard operasional akan tersedia pada issue #38.')">
            <x-empty-state
                icon="heroicon-o-home"
                :title="__('Dashboard belum aktif')"
                :description="__('Halaman ini adalah placeholder sementara agar redirect per peran dapat diuji.')"
            />
        </x-card>
    </div>
</x-layouts.app>
