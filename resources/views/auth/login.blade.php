<x-layouts.guest title="Masuk" max-width="sm">
    <x-card>
        <div class="text-center">
            <x-badge color="brand">Autentikasi</x-badge>
            <h1 class="mt-3 font-display text-2xl font-semibold">Masuk ke Kantin Kita</h1>
            <p class="mt-1 text-sm text-ink-700">Gunakan username dan kata sandi akun Anda.</p>
        </div>

        @if (session('status'))
            <x-alert type="info" class="mt-4">{{ session('status') }}</x-alert>
        @endif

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

        <p class="mt-6 text-center text-xs text-ink-700">
            Akun demo: <span class="font-semibold">pemesan</span>,
            <span class="font-semibold">kasir</span>,
            <span class="font-semibold">dapur</span>
            &middot; kata sandi: <span class="font-semibold">password</span>
        </p>

        <p class="mt-3 text-center text-sm text-ink-700">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Daftar</a>
        </p>
    </x-card>

    <p class="mt-4 text-center text-sm text-ink-700">
        <a href="{{ url('/') }}" class="font-semibold text-brand-700 hover:underline">Kembali ke beranda</a>
    </p>
</x-layouts.guest>
