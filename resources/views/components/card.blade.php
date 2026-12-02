@props(['title' => null, 'description' => null])

<section {{ $attributes->class(['rounded-card border border-border bg-surface p-4 shadow-card sm:p-6']) }}>
    @if ($title || isset($header))
        <header class="mb-4 flex flex-col gap-1">
            @if (isset($header))
                {{ $header }}
            @else
                <h2 class="text-lg font-semibold text-text">{{ $title }}</h2>
                @if ($description)
                    <p class="text-sm text-text-muted">{{ $description }}</p>
                @endif
            @endif
        </header>
    @endif
    {{ $slot }}
</section>
