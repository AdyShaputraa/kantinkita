<x-layouts.app :title="__('Profil')">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ __('Profil') }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ __('Perbarui data akun Anda.') }}</p>
        </div>

        <x-card :title="__('Informasi akun')" :description="__('Data ini dipakai untuk masuk dan dihubungi.')" :heading-level="2">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input
                        :label="__('Nama lengkap')"
                        name="nama_lengkap"
                        :value="$user->nama_lengkap"
                        autocomplete="name"
                        :placeholder="__('Nama lengkap Anda')"
                        required
                        autofocus
                    />

                    <x-input
                        :label="__('Username')"
                        name="username"
                        :value="$user->username"
                        autocomplete="username"
                        :placeholder="__('Contoh: adyshptr_')"
                        :hint="__('Hanya huruf, angka, tanda hubung, dan garis bawah.')"
                        required
                    />

                    <x-input
                        :label="__('Nomor kontak')"
                        name="no_kontak"
                        type="tel"
                        :value="$user->no_kontak"
                        autocomplete="tel"
                        :placeholder="__('0812xxxxxxx (opsional)')"
                    />

                    @if ($user->google_id)
                        @if ($user->email)
                            <div>
                                <p class="text-sm font-medium text-ink-900">{{ __('Email') }}</p>
                                <p class="mt-1 block w-full rounded-lg border border-ink-900/15 bg-ink-50 px-3 py-2 text-sm text-ink-700">
                                    {{ $user->email }}
                                </p>
                                <p class="mt-1 text-xs text-ink-700">
                                    {{ __('Email terhubung dengan akun Google dan tidak dapat diubah.') }}
                                </p>
                            </div>
                        @endif
                    @else
                        <x-input
                            :label="__('Email')"
                            name="email"
                            type="email"
                            :value="$user->email"
                            autocomplete="email"
                            placeholder="nama@email.com"
                            :hint="__('Dipakai untuk menerima tautan reset kata sandi.')"
                        />
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-button type="submit">{{ __('Simpan Perubahan') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
