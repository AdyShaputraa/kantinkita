<x-layouts.app title="Antrean Dapur">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">Antrean Dapur</h1>
            <p class="mt-1 text-sm text-ink-700">Pesanan yang sudah dibayar dan perlu disiapkan.</p>
        </div>

        <x-card title="Modul dalam pengerjaan" description="Antrean dapur akan tersedia pada issue #30.">
            <x-empty-state
                icon="heroicon-o-fire"
                title="Antrean belum aktif"
                description="Halaman ini adalah placeholder sementara agar redirect per peran dapat diuji."
            />
        </x-card>
    </div>
</x-layouts.app>
