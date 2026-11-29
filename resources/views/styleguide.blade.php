@php
    $role = in_array(request('role'), ['pemesan', 'kasir', 'dapur'], true) ? request('role') : 'kasir';

    $timeline = [
        ['label' => 'Pesanan dibuat', 'time' => '25 Nov 2026, 11:05', 'actor' => 'Naufal', 'state' => 'done'],
        ['label' => 'Pembayaran lunas', 'time' => '25 Nov 2026, 11:07', 'actor' => 'Kasir', 'state' => 'done'],
        ['label' => 'Sedang diproses', 'time' => '25 Nov 2026, 11:10', 'actor' => 'Dapur', 'state' => 'current'],
        ['label' => 'Siap diambil', 'time' => '-', 'state' => 'pending'],
    ];
@endphp

<x-layouts.app :role="$role" title="Styleguide Komponen">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-2xl font-semibold">Styleguide</h1>
                <p class="mt-1 text-sm text-ink-700">Halaman internal untuk memverifikasi komponen dan navigasi per peran.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach (['pemesan', 'kasir', 'dapur'] as $option)
                    <x-button
                        :href="url('/styleguide?role='.$option)"
                        :variant="$role === $option ? 'primary' : 'secondary'"
                        size="sm"
                    >
                        {{ ucfirst($option) }}
                    </x-button>
                @endforeach
            </div>
        </div>

        <x-card title="Tombol" description="Variant, ukuran, dan keadaan nonaktif.">
            <div class="flex flex-wrap items-center gap-3">
                <x-button>Primer</x-button>
                <x-button variant="secondary">Sekunder</x-button>
                <x-button variant="ghost">Ghost</x-button>
                <x-button variant="danger">Bahaya</x-button>
                <x-button disabled>Nonaktif</x-button>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-3">
                <x-button size="sm">Kecil</x-button>
                <x-button size="md">Sedang</x-button>
                <x-button size="lg">Besar</x-button>
            </div>
        </x-card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Badge" description="Warna dasar dan status pesanan.">
                <div class="flex flex-wrap gap-2">
                    <x-badge color="neutral">Netral</x-badge>
                    <x-badge color="brand">Brand</x-badge>
                    <x-badge color="success">Sukses</x-badge>
                    <x-badge color="warning">Peringatan</x-badge>
                    <x-badge color="danger">Bahaya</x-badge>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-status-badge status="menunggu_konfirmasi" />
                    <x-status-badge status="diproses" />
                    <x-status-badge status="siap_diambil" />
                    <x-status-badge status="selesai" />
                    <x-status-badge status="dibatalkan" />
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-stock-badge :stock="12" />
                    <x-stock-badge :stock="0" />
                    <x-stock-badge :stock="5" :active="false" />
                </div>
            </x-card>

            <x-card title="Form" description="Input dengan label, hint, dan error.">
                <div class="space-y-4">
                    <x-input label="Nama menu" name="nama_menu" placeholder="Contoh: Nasi Goreng Ayam" required hint="Maksimal 100 karakter." />
                    <x-input label="Harga" name="harga" type="number" placeholder="15000" />
                    <x-input label="Kata sandi" name="password" type="password" hint="Minimal 8 karakter." />
                </div>
            </x-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-card title="Timeline Status">
                <x-timeline :items="$timeline" />
            </x-card>

            <x-card title="Alert & Empty State">
                <div class="space-y-3">
                    <x-alert type="success">Pesanan berhasil dibuat.</x-alert>
                    <x-alert type="error">Stok menu tidak mencukupi.</x-alert>
                    <x-alert type="warning">Pesanan belum dibayar.</x-alert>
                    <x-alert type="info">Pembayaran diverifikasi manual oleh kasir.</x-alert>
                </div>

                <div class="mt-4">
                    <x-empty-state
                        icon="heroicon-o-clipboard-document-list"
                        title="Belum ada pesanan"
                        description="Pesanan yang Anda buat akan muncul di sini."
                    >
                        <x-slot:action>
                            <x-button size="sm" variant="secondary">Lihat katalog</x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            </x-card>
        </div>

        <x-card title="Modal" description="Dipicu oleh event Alpine.">
            <x-button
                variant="secondary"
                x-on:click="$dispatch('open-modal-demo')"
            >
                Buka modal contoh
            </x-button>

            <x-modal name="demo" title="Konfirmasi pembatalan">
                <p class="text-sm text-ink-700">
                    Pesanan akan dibatalkan dan stok dikembalikan. Tindakan ini tidak dapat diurungkan.
                </p>

                <x-slot:footer>
                    <x-button variant="secondary" x-on:click="$dispatch('close-modal-demo')">Tutup</x-button>
                    <x-button variant="danger">Ya, batalkan</x-button>
                </x-slot:footer>
            </x-modal>
        </x-card>

        <x-card title="Pagination">
            <p class="text-sm text-ink-700">Contoh 45 data, 10 per halaman.</p>
            <x-pagination :paginator="$paginator" />
        </x-card>

        <x-card title="Halaman Error">
            <div class="flex flex-wrap gap-3">
                <x-button :href="url('/dev/403')" variant="secondary" size="sm">Coba 403</x-button>
                <x-button :href="url('/halaman-tidak-ada')" variant="secondary" size="sm">Coba 404</x-button>
            </div>
        </x-card>
    </div>
</x-layouts.app>
