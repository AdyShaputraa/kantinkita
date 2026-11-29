<x-layouts.guest :title="__('Masuk')">
    <x-slot:media>
        <x-auth-media />
    </x-slot:media>

    <div>
        <h1 class="font-display text-2xl font-semibold leading-tight sm:text-3xl">{{ __('Masuk ke Kantin Kita') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-700">
            {{ __('Gunakan username dan kata sandi akun Anda.') }}
        </p>
    </div>

    @if (session('status'))
        <x-alert type="info" class="mt-5">{{ session('status') }}</x-alert>
    @endif

    @error('google')
        <x-alert type="error" class="mt-5">{{ $message }}</x-alert>
    @enderror

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <x-input
            :label="__('Username atau email')"
            name="username"
            autocomplete="username"
            :placeholder="__('Masukkan username atau email')"
            required
            autofocus
        />

        <x-input
            :label="__('Kata sandi')"
            name="password"
            type="password"
            autocomplete="current-password"
            :placeholder="__('Masukkan kata sandi')"
            required
        />

        <div class="-mt-2 text-right">
            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-link hover:underline">
                {{ __('Lupa kata sandi?') }}
            </a>
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-700">
            <input
                type="checkbox"
                name="remember"
                value="1"
                class="h-4 w-4 rounded border-ink-900/20 text-brand-600 focus:ring-brand-500"
            >
            {{ __('Ingat saya') }}
        </label>

        <x-button type="submit" class="w-full">
            <x-heroicon-o-arrow-right-on-rectangle class="h-4 w-4" />
            {{ __('Masuk') }}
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

    <p class="mt-2 text-center text-xs leading-relaxed text-ink-700">
        {{ __('Akun staf masuk dengan username dan kata sandi, bukan Google.') }}
    </p>

    <div class="mt-6 rounded-lg border border-ink-900/10 bg-ink-50 px-4 py-3">
        <p class="text-xs font-semibold text-ink-900">{{ __('Akun demo') }}</p>
        <p class="mt-1 text-xs leading-relaxed text-ink-700">
            <span class="font-semibold">pemesan</span>,
            <span class="font-semibold">kasir</span>,
            <span class="font-semibold">dapur</span>,
            <span class="font-semibold">admin</span>
            &middot; {{ __('kata sandi:') }} <span class="font-semibold">password</span>
        </p>
    </div>

    <p class="mt-5 text-sm text-ink-700 text-center">
        {{ __('Belum punya akun?') }}
        <a href="{{ route('register') }}" class="font-semibold text-link hover:underline">{{ __('Daftar') }}</a>
    </p>
</x-layouts.guest>
