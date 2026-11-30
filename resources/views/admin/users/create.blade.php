<x-layouts.app :title="__('Tambah Akun')">
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-link hover:underline">
                <x-heroicon-o-arrow-left class="h-4 w-4" />
                {{ __('Kembali ke daftar akun') }}
            </a>

            <h1 class="mt-3 font-display text-2xl font-semibold">{{ __('Tambah Akun') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Isi data akun baru.') }}</p>
        </div>

        <x-card>
            @include('admin.users._form')
        </x-card>
    </div>
</x-layouts.app>
