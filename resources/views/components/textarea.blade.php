@props([
    'name',
    'label',
    'id' => null,
    'value' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'rows' => 4,
])

@php
    $fieldId = $id ?? $name;
    $errorMessage = $error ?? ($errors->first($name) ?: null);
@endphp

<div class="flex flex-col gap-2">
    <label for="{{ $fieldId }}" class="text-sm font-semibold text-text">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
            <span class="sr-only">wajib diisi</span>
        @endif
    </label>
    <textarea
        id="{{ $fieldId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        @if ($hint) aria-describedby="{{ $fieldId }}-hint" @endif
        @if ($errorMessage) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif
        {{ $attributes->class([
            'w-full rounded-control border bg-surface px-3 py-2 text-base text-text placeholder:text-text-muted',
            'border-danger' => $errorMessage,
            'border-border' => ! $errorMessage,
        ]) }}
    >{{ old($name, $value) }}</textarea>
    @if ($hint && ! $errorMessage)
        <p id="{{ $fieldId }}-hint" class="text-sm text-text-muted">{{ $hint }}</p>
    @endif
    @if ($errorMessage)
        <p id="{{ $fieldId }}-error" class="text-sm font-semibold text-danger">{{ $errorMessage }}</p>
    @endif
</div>
