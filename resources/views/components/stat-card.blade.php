@props(['label', 'value', 'icon' => 'chart', 'description' => null])

<x-card {{ $attributes }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-text-muted">{{ $label }}</p>
            <p class="mt-2 truncate text-[28px] font-bold leading-tight tabular-nums text-text">{{ $value }}</p>
            @if ($description)
                <p class="mt-2 text-sm text-text-muted">{{ $description }}</p>
            @endif
        </div>
        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
            <x-icon :name="$icon" class="size-5" />
        </span>
    </div>
</x-card>
