<x-layouts.app :title="__('Dashboard Kasir')">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Dashboard Kasir') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Ringkasan operasional dan antrean pesanan hari ini.') }}</p>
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
