<x-layouts.guest title="Daftar" max-width="sm">
    <x-card>
        <div class="text-center">
            <x-badge color="brand">Registrasi</x-badge>
            <h1 class="mt-3 font-display text-2xl font-semibold">Daftar Akun Pemesan</h1>
            <p class="mt-1 text-sm text-ink-700">
                Akun baru otomatis berperan sebagai pemesan.
            </p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf

            <x-input
                label="Nama lengkap"
                name="nama_lengkap"
                autocomplete="name"
                placeholder="Nama lengkap Anda"
                required
                autofocus
            />

            <x-input
                label="Username"
                name="username"
                autocomplete="username"
                placeholder="Contoh: naufal"
                hint="Hanya huruf, angka, tanda hubung, dan garis bawah."
                required
            />

            <x-input
                label="Nomor kontak"
                name="no_kontak"
                type="tel"
                autocomplete="tel"
                placeholder="0812xxxxxxx (opsional)"
            />

            <x-input
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                required
            />

            <x-input
                label="Konfirmasi kata sandi"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                required
            />

            <x-button type="submit" class="w-full">
                <x-heroicon-o-user-plus class="h-4 w-4" />
                Daftar
            </x-button>
        </form>
    </x-card>

    <p class="mt-4 text-center text-sm text-ink-700">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Masuk</a>
    </p>
</x-layouts.guest>
