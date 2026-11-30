@props(['name', 'role' => null])

@php
    $initial = mb_substr($name, 0, 1);
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        items() {
            return [...this.$refs.menu.querySelectorAll('[role=menuitem]')];
        },
        show() {
            this.open = true;
            this.$nextTick(() => {
                window.requestAnimationFrame(() => this.items()[0]?.focus());
            });
        },
        close(focusTrigger = true) {
            this.open = false;

            if (focusTrigger) {
                this.$nextTick(() => this.$refs.trigger.focus());
            }
        },
        toggle() {
            this.open ? this.close() : this.show();
        },
        move(step) {
            const items = this.items();

            if (items.length === 0) {
                return;
            }

            const current = items.indexOf(document.activeElement);
            const next = (current + step + items.length) % items.length;

            items[next].focus();
        },
    }"
    x-on:keydown.escape.stop="close()"
    x-on:click.outside="close(false)"
    x-on:focusout="if (! $el.contains($event.relatedTarget)) close(false)"
>
    <button
        id="account-menu-trigger"
        type="button"
        x-ref="trigger"
        x-on:click="toggle()"
        x-on:keydown.down.prevent="show()"
        x-bind:aria-expanded="open"
        aria-haspopup="menu"
        aria-controls="account-menu"
        class="flex min-h-11 items-center gap-2 rounded-lg p-1.5 text-ink-700 hover:bg-ink-900/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
    >
        <span class="sr-only">{{ __('Menu akun') }}: {{ $name }}{{ $role ? ' '.$role : '' }}</span>

        <span class="hidden text-right sm:block" aria-hidden="true">
            <span class="block max-w-40 truncate text-sm font-semibold leading-tight text-ink-900">{{ $name }}</span>
            @if ($role)
                <span class="block max-w-40 truncate text-xs text-ink-700">{{ $role }}</span>
            @endif
        </span>

        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-soft font-display text-sm font-semibold text-accent-soft-text" aria-hidden="true">
            {{ $initial }}
        </span>

        <x-heroicon-o-chevron-down class="hidden h-4 w-4 sm:block" />
    </button>

    <div
        id="account-menu"
        x-ref="menu"
        x-show="open"
        x-cloak
        x-on:keydown.down.prevent="move(1)"
        x-on:keydown.up.prevent="move(-1)"
        x-on:keydown.home.prevent="items()[0]?.focus()"
        x-on:keydown.end.prevent="items().at(-1)?.focus()"
        role="menu"
        aria-labelledby="account-menu-trigger"
        class="absolute right-0 z-30 mt-2 w-56 rounded-card border border-ink-900/10 bg-surface p-1 shadow-card"
    >
        <a
            href="{{ route('profile.edit') }}"
            role="menuitem"
            class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600"
        >
            <x-heroicon-o-user class="h-4 w-4" />
            {{ __('Profil') }}
        </a>

        <a
            href="{{ route('settings.edit') }}"
            role="menuitem"
            class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-ink-700 hover:bg-ink-900/5 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600"
        >
            <x-heroicon-o-cog-6-tooth class="h-4 w-4" />
            {{ __('Pengaturan') }}
        </a>

        <div class="my-1 border-t border-ink-900/10" role="separator"></div>

        <form method="POST" action="{{ route('logout') }}" role="none">
            @csrf
            <button
                type="submit"
                role="menuitem"
                class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-danger-600 hover:bg-danger-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-danger-600"
            >
                <x-heroicon-o-arrow-right-on-rectangle class="h-4 w-4" />
                {{ __('Keluar') }}
            </button>
        </form>
    </div>
</div>
