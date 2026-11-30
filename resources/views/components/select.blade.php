@props(['label' => null, 'name', 'options' => [], 'selected' => null, 'placeholder' => null, 'hint' => null])

@php
    $id = $attributes->get('id', $name);
    $current = old($name, $selected);
    $hasError = $errors->has($name);
    $hintId = $hint ? $id.'-hint' : null;
    $describedBy = collect([$hasError ? $id.'-error' : null, $hintId])->filter()->implode(' ');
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

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge([
            'class' => 'mt-1 block min-h-11 w-full rounded-lg border bg-surface px-3 py-2 text-sm shadow-sm transition focus:outline-none focus:ring-2 '
                .($hasError
                    ? 'border-danger-600 focus:border-danger-600 focus:ring-danger-600'
                    : 'border-ink-900/15 focus:border-brand-600 focus:ring-brand-600'),
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1 text-xs text-ink-700">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>
    @enderror
</div>
