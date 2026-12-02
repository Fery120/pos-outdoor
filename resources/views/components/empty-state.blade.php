@props(['title', 'description', 'icon' => 'box'])

<div {{ $attributes->class(['flex flex-col items-center justify-center gap-3 rounded-card border border-dashed border-border bg-surface px-5 py-10 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-primary/10 text-primary">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <h3 class="text-lg font-semibold text-text">{{ $title }}</h3>
    <p class="max-w-md text-sm text-text-muted">{{ $description }}</p>
    @if (isset($action))
        <div class="mt-1">{{ $action }}</div>
    @endif
</div>
