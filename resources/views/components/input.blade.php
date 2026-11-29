@props(['label' => null, 'name', 'type' => 'text', 'hint' => null, 'value' => null])

@php
    $id = $attributes->get('id', $name);
    $inputValue = $type === 'password' ? null : old($name, $value);
    $hasError = $errors->has($name);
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

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $inputValue }}"
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->merge([
            'class' => 'mt-1 block w-full rounded-lg border bg-surface px-3 py-2 text-sm shadow-sm transition placeholder:text-ink-700/75 focus:outline-none focus:ring-1 '
                .($hasError
                    ? 'border-danger-600 focus:border-danger-600 focus:ring-danger-600'
                    : 'border-ink-900/15 focus:border-brand-500 focus:ring-brand-500'),
        ]) }}
    />

    @if ($hint)
        <p class="mt-1 text-xs text-ink-700">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>
    @enderror
</div>
