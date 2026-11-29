@props(['title' => null, 'role' => null])

@php
    $user = auth()->user();
    $roleValue = $role ?? $user?->roleValue();
    $items = \App\Support\Navigation::for($roleValue);
    $roleLabel = \App\Support\Navigation::label($roleValue);
    $displayName = $user?->nama_lengkap ?? 'Tamu';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · Kantin Kita' : 'Kantin Kita' }}</title>
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="h-full overflow-x-hidden bg-ink-50 font-sans text-ink-900 antialiased"
    style="--sidebar-w: 16rem"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: false,
        init() {
            try {
                this.sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
            } catch (error) {
                this.sidebarCollapsed = false;
            }
        },
        toggleSidebarCollapsed() {
            this.sidebarCollapsed = ! this.sidebarCollapsed;

            try {
                localStorage.setItem('sidebar-collapsed', String(this.sidebarCollapsed));
            } catch (error) {
                // Preferensi tetap berlaku selama sesi walau storage diblokir.
            }
        },
    }"
    x-bind:style="sidebarCollapsed ? { '--sidebar-w': '5rem' } : { '--sidebar-w': '16rem' }"
>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow">
        {{ __('Lewati ke konten') }}
    </a>

    <aside
        id="app-sidebar"
        class="fixed inset-y-0 left-0 z-30 hidden border-r border-ink-900/10 bg-surface lg:block lg:w-[var(--sidebar-w)]"
    >
        <x-sidebar :items="$items" collapsible />
    </aside>

    <div x-cloak x-show="sidebarOpen" class="fixed inset-0 z-40 lg:hidden">
        <div class="absolute inset-0 bg-black/50" x-on:click="sidebarOpen = false" aria-hidden="true"></div>

        <aside class="relative h-full w-72 max-w-[85%] border-r border-ink-900/10 bg-surface shadow-xl">
            <button
                type="button"
                class="absolute right-3 top-3 rounded-lg p-1.5 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                x-on:click="sidebarOpen = false"
                aria-label="{{ __('Tutup navigasi') }}"
            >
                <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>

            <x-sidebar :items="$items" />
        </aside>
    </div>

    <div class="lg:pl-[var(--sidebar-w)]">
        <header class="sticky top-0 z-20 border-b border-ink-900/10 bg-surface/90 backdrop-blur">
            <div class="flex h-16 items-center gap-2 px-4 sm:gap-3 sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="-ml-1 rounded-lg p-2 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden"
                    x-on:click="sidebarOpen = true"
                    aria-label="{{ __('Buka navigasi') }}"
                    title="{{ __('Buka navigasi') }}"
                >
                    <x-heroicon-o-bars-3 class="h-6 w-6" />
                </button>

                <button
                    type="button"
                    class="-ml-1 hidden rounded-lg p-2 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 lg:inline-flex"
                    x-on:click="toggleSidebarCollapsed()"
                    aria-controls="app-sidebar"
                    aria-expanded="true"
                    x-bind:aria-expanded="sidebarCollapsed ? 'false' : 'true'"
                    x-bind:aria-label="sidebarCollapsed ? '{{ __('Bentangkan navigasi') }}' : '{{ __('Ciutkan navigasi') }}'"
                    x-bind:title="sidebarCollapsed ? '{{ __('Bentangkan navigasi') }}' : '{{ __('Ciutkan navigasi') }}'"
                >
                    <x-heroicon-o-bars-3 class="h-6 w-6" />
                </button>

                <div class="min-w-0 flex-1">
                    <p class="truncate font-display text-lg font-semibold text-ink-900">{{ $title ?? 'Kantin Kita' }}</p>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-3">
                    <x-theme-switcher />
                    <x-language-switcher responsive />

                    <span class="h-6 w-px bg-ink-900/15" aria-hidden="true"></span>

                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-semibold leading-tight text-ink-900">{{ $displayName }}</p>
                        <p class="text-xs text-ink-700">{{ $roleLabel }}</p>
                    </div>

                    <span class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-soft font-display text-sm font-semibold text-accent-soft-text sm:flex" aria-hidden="true">
                        {{ mb_substr($displayName, 0, 1) }}
                    </span>

                    @if ($user && Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="rounded-lg p-2 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                aria-label="{{ __('Keluar') }}"
                                title="{{ __('Keluar') }}"
                            >
                                <x-heroicon-o-arrow-right-on-rectangle class="h-5 w-5" />
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </header>

        <main id="main-content" class="w-full px-4 py-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
            @endif

            @if (session('error'))
                <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
            @endif

            @if (session('status'))
                <x-alert type="info" class="mb-4">{{ session('status') }}</x-alert>
            @endif

            {{ $slot }}
        </main>
    </div>
</body>
</html>
