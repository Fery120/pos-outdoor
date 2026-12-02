@props(['title', 'description' => null])

<div x-data="overlayDialog()">
    @if (isset($trigger))
        <div x-on:click="show()">{{ $trigger }}</div>
    @else
        <x-button variant="secondary" x-on:click="show()">Buka panel bawah</x-button>
    @endif

    <div
        x-cloak
        x-show="open"
        x-transition.opacity.duration.150ms
        x-on:click.self="close()"
        x-on:keydown.escape.window="close()"
        class="fixed inset-0 z-50 flex items-end justify-center bg-stone-950/60 p-0 md:items-center md:p-4"
    >
        <section
            x-ref="dialog"
            x-on:keydown="trapFocus($event)"
            x-transition:enter="transition duration-200 ease-out motion-reduce:transition-none"
            x-transition:enter-start="translate-y-full opacity-0 md:translate-y-4"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-full opacity-0 md:translate-y-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sheet-title-{{ $name ?? 'panel' }}"
            @if ($description) aria-describedby="sheet-description-{{ $name ?? 'panel' }}" @endif
            tabindex="-1"
            class="max-h-[90vh] w-full overflow-y-auto rounded-t-card bg-surface p-5 shadow-overlay md:max-w-lg md:rounded-card"
        >
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-border md:hidden" aria-hidden="true"></div>
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h2 id="sheet-title-{{ $name ?? 'panel' }}" class="text-lg font-semibold text-text">{{ $title }}</h2>
                    @if ($description)
                        <p id="sheet-description-{{ $name ?? 'panel' }}" class="text-sm text-text-muted">{{ $description }}</p>
                    @endif
                </div>
                <x-button variant="ghost" size="icon" aria-label="Tutup panel" x-on:click="close()">
                    <x-icon name="close" class="size-5" />
                </x-button>
            </div>
            <div class="mt-5">{{ $slot }}</div>
        </section>
    </div>
</div>
