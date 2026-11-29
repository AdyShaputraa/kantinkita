@php
    $roleOptions = collect($roles)
        ->mapWithKeys(fn ($role) => [$role->value => $role->label()])
        ->all();
@endphp

<x-layouts.app :title="__('Kelola Akun')">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold">{{ __('Kelola Akun') }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ __('Lihat, buat, dan perbarui akun pengguna.') }}</p>
            </div>

            <x-button href="{{ route('admin.users.create') }}">
                <x-heroicon-o-plus class="h-4 w-4" />
                {{ __('Tambah Akun') }}
            </x-button>
        </div>

        <x-card :padding="false">
            <form
                method="GET"
                action="{{ route('admin.users.index') }}"
                class="grid gap-4 border-b border-ink-900/10 p-5 sm:grid-cols-2 xl:grid-cols-[13rem_11rem_auto] xl:items-end"
            >
                <x-select
                    :label="__('Peran')"
                    name="role"
                    :options="$roleOptions"
                    :selected="$selectedRole"
                    :placeholder="__('Semua peran')"
                />

                <x-select
                    :label="__('Status')"
                    name="status"
                    :options="['aktif' => __('Aktif'), 'nonaktif' => __('Nonaktif')]"
                    :selected="$selectedStatus"
                    :placeholder="__('Semua status')"
                />

                <div class="flex flex-wrap gap-2">
                    <x-button type="submit" variant="secondary">{{ __('Terapkan') }}</x-button>

                    @if ($hasFilters)
                        <x-button href="{{ route('admin.users.index') }}" variant="ghost">{{ __('Reset') }}</x-button>
                    @endif
                </div>
            </form>

            @if ($users->isEmpty())
                <div class="p-5">
                    <x-empty-state
                        icon="heroicon-o-users"
                        :title="__('Akun tidak ditemukan')"
                        :description="__('Ubah filter atau tambahkan akun baru.')"
                    >
                        <x-slot:action>
                            <x-button href="{{ route('admin.users.create') }}" size="sm">
                                <x-heroicon-o-plus class="h-4 w-4" />
                                {{ __('Tambah Akun') }}
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @else
                <div class="divide-y divide-ink-900/10 md:hidden">
                    @foreach ($users as $user)
                        <div class="space-y-3 p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink-900">{{ $user->nama_lengkap }}</p>
                                    <p class="mt-0.5 truncate text-xs text-ink-700">{{ $user->username }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-ink-100 px-2 py-0.5 text-xs font-semibold text-ink-700">
                                    {{ $user->role->label() }}
                                </span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-xs font-semibold',
                                    'bg-success-50 text-success-700' => $user->aktif,
                                    'bg-danger-50 text-danger-700' => ! $user->aktif,
                                ])>
                                    {{ $user->aktif ? __('Aktif') : __('Nonaktif') }}
                                </span>

                                @if ($user->email)
                                    <span class="truncate text-xs text-ink-700">{{ $user->email }}</span>
                                @endif
                            </div>

                            @if ($user->no_kontak)
                                <p class="text-xs text-ink-700">{{ $user->no_kontak }}</p>
                            @endif

                            <x-button href="{{ route('admin.users.edit', $user) }}" size="sm" variant="ghost" class="w-full">
                                {{ __('Ubah') }}
                            </x-button>
                        </div>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-ink-900/10 text-sm">
                        <thead class="bg-ink-50 text-left text-xs font-semibold text-ink-700">
                            <tr>
                                <th scope="col" class="px-5 py-3">{{ __('Akun') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('Kontak') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('Peran') }}</th>
                                <th scope="col" class="px-5 py-3">{{ __('Status') }}</th>
                                <th scope="col" class="px-5 py-3 text-right">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-900/10">
                            @foreach ($users as $user)
                                <tr class="align-top">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-ink-900">{{ $user->nama_lengkap }}</p>
                                        <p class="mt-0.5 text-xs text-ink-700">{{ $user->username }}</p>
                                        @if ($user->email)
                                            <p class="mt-0.5 text-xs text-ink-700">{{ $user->email }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-ink-700">{{ $user->no_kontak ?: '-' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full bg-ink-100 px-2 py-0.5 text-xs font-semibold text-ink-700">
                                            {{ $user->role->label() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                                            'bg-success-50 text-success-700' => $user->aktif,
                                            'bg-danger-50 text-danger-700' => ! $user->aktif,
                                        ])>
                                            {{ $user->aktif ? __('Aktif') : __('Nonaktif') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <x-button href="{{ route('admin.users.edit', $user) }}" size="sm" variant="ghost">
                                            {{ __('Ubah') }}
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink-900/10 px-5 py-4">
                    <p class="text-xs text-ink-700">
                        {{ __('Menampilkan :first-:last dari :total akun', ['first' => $users->firstItem(), 'last' => $users->lastItem(), 'total' => $users->total()]) }}
                    </p>

                    <x-pagination :paginator="$users" always class="w-full sm:w-auto" />
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
