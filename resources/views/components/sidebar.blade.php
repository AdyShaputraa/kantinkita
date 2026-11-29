@props(['items' => [], 'roleLabel' => 'Tamu'])

<div class="flex h-full flex-col gap-6 p-4">
    <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-lg px-1 py-1">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
            <x-heroicon-o-shopping-bag class="h-5 w-5" />
        </span>
        <span class="leading-tight">
            <span class="block font-display text-lg font-semibold text-ink-900">Kantin Kita</span>
            <span class="block text-xs text-ink-700">Kantin Kampus</span>
        </span>
    </a>

    <div class="flex-1 overflow-y-auto">
        <x-nav-list :items="$items" />
    </div>

    <div class="rounded-lg bg-ink-50 px-3 py-2 text-xs text-ink-700">
        Peran aktif: <span class="font-semibold text-ink-900">{{ $roleLabel }}</span>
    </div>
</div>
