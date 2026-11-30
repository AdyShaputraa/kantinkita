<x-layouts.app :title="$title">
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold">{{ $title }}</h1>
            <p class="mt-1 text-sm text-ink-700">{{ $description }}</p>
        </div>

        <x-card :title="__('Modul dalam pengerjaan')" :description="$note" :heading-level="2">
            <x-empty-state
                :icon="$icon"
                :title="$heading"
                :description="$note"
                :heading-level="3"
            />
        </x-card>
    </div>
</x-layouts.app>
