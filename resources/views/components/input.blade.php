@props(['label' => null, 'name', 'type' => 'text', 'hint' => null, 'value' => null])

@php
    $id = $attributes->get('id', $name);
    $isPassword = $type === 'password';
    $inputValue = $isPassword ? null : old($name, $value);
    $hasError = $errors->has($name);

    $inputClasses = 'block w-full rounded-lg border bg-surface px-3 py-2 text-sm shadow-sm transition placeholder:text-ink-700/75 focus:outline-none focus:ring-1 '
        .($hasError
            ? 'border-danger-600 focus:border-danger-600 focus:ring-danger-600'
            : 'border-ink-900/15 focus:border-brand-500 focus:ring-brand-500');

    if ($isPassword) {
        $inputClasses .= ' pr-10';
    } else {
        $inputClasses = 'mt-1 '.$inputClasses;
    }
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-ink-900">
            {{ $label }}
            @if ($attributes->get('required'))
                <span class="text-danger-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($isPassword)
        <div class="relative mt-1" x-data="{ show: false }">
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="password"
                x-bind:type="show ? 'text' : 'password'"
                value="{{ $inputValue }}"
                @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                {{ $attributes->merge(['class' => $inputClasses]) }}
            />

            <button
                type="button"
                x-on:click="show = !show"
                x-bind:aria-pressed="show"
                x-bind:aria-label="show ? '{{ __('Sembunyikan kata sandi') }}' : '{{ __('Tampilkan kata sandi') }}'"
                x-bind:title="show ? '{{ __('Sembunyikan kata sandi') }}' : '{{ __('Tampilkan kata sandi') }}'"
                class="absolute inset-y-0 right-0 flex items-center rounded-r-lg px-3 text-ink-700 hover:text-ink-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
            >
                <x-heroicon-o-eye class="h-4 w-4" x-show="!show" />
                <x-heroicon-o-eye-slash class="h-4 w-4" x-show="show" x-cloak />
            </button>
        </div>
    @else
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $inputValue }}"
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->merge(['class' => $inputClasses]) }}
        />
    @endif

    @if ($hint)
        <p class="mt-1 text-xs text-ink-700">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>
    @enderror
</div>
