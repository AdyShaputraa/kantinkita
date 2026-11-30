<x-layouts.app :title="__('Dashboard Admin')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Dashboard Admin') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Pantau dan kelola operasional Kantin Kita.') }}</p>
            </div>

            <x-button href="{{ route('admin.users.index') }}">
                <x-heroicon-o-users class="h-4 w-4" />
                {{ __('Kelola Akun') }}
            </x-button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-card :title="__('Area kasir')" :description="__('Pantau menu, stok, dan laporan penjualan.')" :heading-level="2">
                <x-button href="{{ route('kasir.dashboard') }}" variant="secondary">
                    {{ __('Buka dashboard kasir') }}
                </x-button>
            </x-card>

            <x-card :title="__('Area dapur')" :description="__('Lihat antrean pesanan yang perlu disiapkan.')" :heading-level="2">
                <x-button href="{{ route('dapur.queue') }}" variant="secondary">
                    {{ __('Buka antrean dapur') }}
                </x-button>
            </x-card>

            <x-card :title="__('Area pemesan')" :description="__('Lihat katalog dan halaman pesanan pelanggan.')" :heading-level="2">
                <x-button href="{{ route('catalog.index') }}" variant="secondary">
                    {{ __('Buka katalog') }}
                </x-button>
            </x-card>
        </div>
    </div>
</x-layouts.app>
