<x-layouts.app title="Dashboard Kasir">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">Dashboard Kasir</h1>
            <p class="mt-1 text-sm text-ink-700">Ringkasan operasional dan antrean pesanan hari ini.</p>
        </div>

        <x-card title="Modul dalam pengerjaan" description="Dashboard operasional akan tersedia pada issue #38.">
            <x-empty-state
                icon="heroicon-o-home"
                title="Dashboard belum aktif"
                description="Halaman ini adalah placeholder sementara agar redirect per peran dapat diuji."
            />
        </x-card>
    </div>
</x-layouts.app>
