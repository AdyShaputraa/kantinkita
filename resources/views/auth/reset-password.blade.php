<x-layouts.guest :title="__('Atur ulang kata sandi')">
    <x-slot:media>
        <x-auth-media
            :title="__('Buat kata sandi baru yang aman.')"
            :description="__('Gunakan kombinasi yang mudah Anda ingat dan sulit ditebak orang lain.')"
        />
    </x-slot:media>

    <div>
        <h1 class="font-display text-2xl font-semibold leading-tight sm:text-3xl">{{ __('Atur ulang kata sandi') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-700">
            {{ __('Masukkan kata sandi baru untuk akun Anda.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input
            :label="__('Email')"
            name="email"
            type="email"
            :value="$request->email"
            autocomplete="email"
            required
        />

        <x-input
            :label="__('Kata sandi baru')"
            name="password"
            type="password"
            autocomplete="new-password"
            :placeholder="__('Minimal 8 karakter')"
            required
            autofocus
        />

        <x-input
            :label="__('Konfirmasi kata sandi baru')"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
            :placeholder="__('Ulangi kata sandi baru')"
            required
        />

        <x-button type="submit" class="w-full">
            <x-heroicon-o-lock-closed class="h-4 w-4" />
            {{ __('Simpan kata sandi baru') }}
        </x-button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-700">
        <a href="{{ route('login') }}" class="font-semibold text-link hover:underline">
            {{ __('Kembali ke halaman masuk') }}
        </a>
    </p>
</x-layouts.guest>
