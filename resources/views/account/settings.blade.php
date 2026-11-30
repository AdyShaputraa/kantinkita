<x-layouts.app :title="__('Pengaturan')">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Pengaturan') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Kelola kata sandi akun Anda.') }}</p>
        </div>

        @if (! $user->hasPassword())
            <x-alert type="info">
                {{ __('Akun ini masuk melalui Google sehingga belum memiliki kata sandi.') }}
            </x-alert>
        @else
            <x-card :title="__('Ubah kata sandi')" :description="__('Masukkan kata sandi saat ini untuk menyimpan kata sandi baru.')" :heading-level="2">
                <form method="POST" action="{{ route('settings.password') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <x-input
                        :label="__('Kata sandi saat ini')"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        :placeholder="__('Masukkan kata sandi saat ini')"
                        required
                    />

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
                        <x-button type="submit">{{ __('Ubah kata sandi') }}</x-button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
</x-layouts.app>
