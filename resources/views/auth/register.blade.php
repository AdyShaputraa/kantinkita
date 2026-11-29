<x-layouts.guest title="Daftar" media-first>
    <x-slot:media>
        <x-auth-media
            title="Daftar sekali, pesan kapan saja."
            description="Akun pemesan menyimpan riwayat dan status pesanan Anda di kantin kampus."
        />
    </x-slot:media>

    <div>
        <h1 class="font-display text-2xl font-semibold leading-tight sm:text-3xl">Daftar Akun Pemesan</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-700">
            Akun baru otomatis berperan sebagai pemesan.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-3.5">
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
            placeholder="Contoh: adyshptr_"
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

    <div class="relative my-5">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-ink-900/10"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="bg-white px-3 text-xs text-ink-700">atau</span>
        </div>
    </div>

    <x-button variant="secondary" href="{{ route('auth.google.redirect') }}" class="w-full">
        <x-google-icon />
        Masuk dengan Google
    </x-button>

    <p class="mt-5 text-sm text-ink-700 text-center">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Masuk</a>
    </p>
</x-layouts.guest>
