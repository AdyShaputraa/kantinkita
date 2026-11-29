@php
    $isEdit = isset($user);
    $roleOptions = collect($roles)
        ->mapWithKeys(fn ($role) => [$role->value => $role->label()])
        ->all();
    $selectedRole = old('role', $isEdit ? $user->role->value : \App\Enums\UserRole::Pemesan->value);
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}"
    class="space-y-5"
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-input
            :label="__('Nama lengkap')"
            name="nama_lengkap"
            :value="$user->nama_lengkap ?? null"
            :placeholder="__('Nama lengkap Anda')"
            autocomplete="name"
            required
            autofocus
        />

        <x-input
            :label="__('Username')"
            name="username"
            :value="$user->username ?? null"
            :placeholder="__('Contoh: adyshptr_')"
            :hint="__('Hanya huruf, angka, tanda hubung, dan garis bawah.')"
            autocomplete="username"
            required
        />

        <x-input
            :label="__('Email')"
            name="email"
            type="email"
            :value="$user->email ?? null"
            :placeholder="__('opsional')"
            autocomplete="email"
        />

        <x-input
            :label="__('Nomor kontak')"
            name="no_kontak"
            type="tel"
            :value="$user->no_kontak ?? null"
            :placeholder="__('0812xxxxxxx (opsional)')"
            autocomplete="tel"
        />

        <x-select
            :label="__('Peran')"
            name="role"
            :options="$roleOptions"
            :selected="$selectedRole"
            :placeholder="__('Pilih peran')"
            required
        />
    </div>

    <label class="flex items-start gap-3 rounded-lg border border-ink-900/10 bg-ink-50 px-4 py-3">
        <input type="hidden" name="aktif" value="0">
        <input
            type="checkbox"
            name="aktif"
            value="1"
            class="mt-0.5 h-4 w-4 rounded border-ink-900/20 text-brand-600 focus:ring-brand-500"
            @checked(old('aktif', $user->aktif ?? true))
        >
        <span>
            <span class="block text-sm font-medium text-ink-900">{{ __('Status aktif') }}</span>
            <span class="mt-0.5 block text-xs text-ink-700">{{ __('Akun nonaktif tidak dapat masuk.') }}</span>
        </span>
    </label>

    @unless ($isEdit)
        <div class="grid gap-5 sm:grid-cols-2">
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
        </div>
    @endunless

    <div class="flex flex-wrap items-center gap-3">
        <x-button type="submit">
            {{ $isEdit ? __('Simpan Perubahan') : __('Tambah Akun') }}
        </x-button>

        <x-button href="{{ route('admin.users.index') }}" variant="ghost">{{ __('Batal') }}</x-button>
    </div>
</form>
