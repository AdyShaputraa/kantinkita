<x-layouts.guest :title="__('Daftar')" media-first>
    <x-slot:media>
        <x-auth-media
            :title="__('Daftar sekali, pesan kapan saja.')"
            :description="__('Akun pemesan menyimpan riwayat dan status pesanan Anda di kantin kampus.')"
        />
    </x-slot:media>

    <div>
        <h1 class="font-display text-2xl font-semibold leading-tight sm:text-3xl">{{ __('Daftar Akun Pemesan') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-700">
            {{ __('Akun baru otomatis berperan sebagai pemesan.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-3.5">
        @csrf

        <x-input
            :label="__('Nama lengkap')"
            name="nama_lengkap"
            autocomplete="name"
            :placeholder="__('Nama lengkap Anda')"
            required
            autofocus
        />

        <x-input
            :label="__('Username')"
            name="username"
            autocomplete="username"
            :placeholder="__('Contoh: adyshptr_')"
            :hint="__('Hanya huruf, angka, tanda hubung, dan garis bawah.')"
            required
        />

        <x-input
            :label="__('Nomor kontak')"
            name="no_kontak"
            type="tel"
            autocomplete="tel"
            :placeholder="__('0812xxxxxxx (opsional)')"
        />

        <x-input
            :label="__('Kata sandi')"
            name="password"
            type="password"
            autocomplete="new-password"
            :placeholder="__('Minimal 8 karakter')"
            required
        />

        <x-input
            :label="__('Konfirmasi kata sandi')"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
            :placeholder="__('Ulangi kata sandi')"
            required
        />

        <x-button type="submit" class="w-full">
            <x-heroicon-o-user-plus class="h-4 w-4" />
            {{ __('Daftar') }}
        </x-button>
    </form>

    <div class="relative my-5">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-ink-900/10"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="bg-surface px-3 text-xs text-ink-700">{{ __('atau') }}</span>
        </div>
    </div>

    <x-button variant="secondary" href="{{ route('auth.google.redirect') }}" class="w-full">
        <x-google-icon />
        {{ __('Masuk dengan Google') }}
    </x-button>

    <p class="mt-5 text-sm text-ink-700 text-center">
        {{ __('Sudah punya akun?') }}
        <a href="{{ route('login') }}" class="font-semibold text-link hover:underline">{{ __('Masuk') }}</a>
    </p>
</x-layouts.guest>
