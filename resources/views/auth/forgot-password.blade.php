<x-layouts.guest :title="__('Lupa kata sandi')">
    <x-slot:media>
        <x-auth-media
            :title="__('Tenang, akses akun Anda bisa dipulihkan.')"
            :description="__('Tautan reset dikirim ke email yang terdaftar pada akun Anda.')"
        />
    </x-slot:media>

    <div>
        <h1 class="font-display text-2xl font-semibold leading-tight sm:text-3xl">{{ __('Lupa kata sandi?') }}</h1>
        <p class="mt-3 text-sm leading-relaxed text-ink-700">
            {{ __('Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.') }}
        </p>
    </div>

    @if (session('status'))
        <x-alert type="info" class="mt-5">{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf

        <x-input
            :label="__('Email')"
            name="email"
            type="email"
            autocomplete="email"
            placeholder="nama@email.com"
            required
            autofocus
        />

        <x-button type="submit" class="w-full">
            <x-heroicon-o-envelope class="h-4 w-4" />
            {{ __('Kirim tautan reset') }}
        </x-button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-700">
        <a href="{{ route('login') }}" class="font-semibold text-link hover:underline">
            {{ __('Kembali ke halaman masuk') }}
        </a>
    </p>
</x-layouts.guest>
