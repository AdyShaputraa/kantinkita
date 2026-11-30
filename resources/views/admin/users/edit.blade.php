<x-layouts.app :title="__('Ubah Akun')">
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-link hover:underline">
                <x-heroicon-o-arrow-left class="h-4 w-4" />
                {{ __('Kembali ke daftar akun') }}
            </a>

            <h1 class="mt-3 font-display text-2xl font-semibold">{{ __('Ubah Akun') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Perbarui data akun :name.', ['name' => $user->nama_lengkap]) }}</p>
        </div>

        <x-card>
            @include('admin.users._form')
        </x-card>

        <x-card :title="__('Reset kata sandi')" :description="__('Atur kata sandi baru untuk akun ini.')" :heading-level="2">
            <form method="POST" action="{{ route('admin.users.password', $user) }}" class="space-y-5">
                @csrf
                @method('PATCH')

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input
                        :label="__('Kata sandi baru')"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        :placeholder="__('Minimal 8 karakter')"
                        required
                    />

                    <x-input
                        :label="__('Konfirmasi kata sandi baru')"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :placeholder="__('Ulangi kata sandi baru')"
                        required
                    />
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-button type="submit">{{ __('Reset Kata Sandi') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
