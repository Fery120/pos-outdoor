@props([
    'variant' => 'primary',
    'type' => 'button',
    'loading' => false,
    'disabled' => false,
    'size' => 'default',
])

@php
    $variants = [
        'primary' => 'border border-primary bg-primary text-on-primary hover:bg-primary-hover',
        'secondary' => 'border border-border bg-surface text-text hover:bg-surface-muted',
        'ghost' => 'border border-transparent bg-transparent text-text hover:bg-surface-muted',
        'danger' => 'border border-danger bg-danger text-surface-muted hover:bg-danger/90',
    ];
    $sizes = [
        'default' => 'min-h-11 px-4 py-2',
        'large' => 'min-h-[52px] px-5 py-3',
        'icon' => 'size-11 p-2',
    ];
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'inline-flex items-center justify-center gap-2 rounded-control text-sm font-semibold transition-colors duration-150 motion-reduce:transition-none',
        'focus-visible:outline-offset-2',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['default'],
        'cursor-not-allowed opacity-60' => $disabled || $loading,
    ]) }}
    @disabled($disabled || $loading)
    @if ($loading) aria-busy="true" @endif
>
    @if ($loading)
        <svg class="size-5 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4z" />
        </svg>
        <span class="sr-only">Sedang memuat</span>
    @endif
    {{ $slot }}
</button>
