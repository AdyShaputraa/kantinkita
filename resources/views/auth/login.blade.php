<x-layouts.guest title="Masuk">
    <x-card>
        <div>
            <x-badge color="brand">Autentikasi</x-badge>
            <h1 class="mt-3 font-display text-2xl font-semibold">Masuk ke Kantin Kita</h1>
            <p class="mt-1 text-sm text-ink-700">Gunakan username dan kata sandi akun Anda.</p>
        </div>

        @if (session('status'))
            <x-alert type="info" class="mt-4">{{ session('status') }}</x-alert>
        @endif

        @error('google')
            <x-alert type="error" class="mt-4">{{ $message }}</x-alert>
        @enderror

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf

            <x-input
                label="Username"
                name="username"
                autocomplete="username"
                placeholder="Masukkan username"
                required
                autofocus
            />

            <x-input
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                required
            />

            <label class="flex items-center gap-2 text-sm text-ink-700">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    class="h-4 w-4 rounded border-ink-900/20 text-brand-600 focus:ring-brand-500"
                >
                Ingat saya
            </label>

            <x-button type="submit" class="w-full">
                <x-heroicon-o-arrow-right-on-rectangle class="h-4 w-4" />
                Masuk
            </x-button>
        </form>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                <div class="w-full border-t border-ink-900/10"></div>
            </div>
            <div class="relative flex justify-center">
                <span class="bg-white px-3 text-xs uppercase tracking-wide text-ink-700">atau</span>
            </div>
        </div>

        <x-button variant="secondary" href="{{ route('auth.google.redirect') }}" class="w-full">
            <x-google-icon />
            Masuk dengan Google
        </x-button>

        <p class="mt-6 text-xs text-ink-700">
            Akun demo: <span class="font-semibold">pemesan</span>,
            <span class="font-semibold">kasir</span>,
            <span class="font-semibold">dapur</span>
            &middot; kata sandi: <span class="font-semibold">password</span>
        </p>

        <p class="mt-3 text-sm text-ink-700">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Daftar</a>
        </p>
    </x-card>
</x-layouts.guest>
