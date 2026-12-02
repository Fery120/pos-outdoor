@props(['title', 'description' => null])

<div x-data="overlayDialog()" {{ $attributes }}>
    @if (isset($trigger))
        <div x-on:click="show()">{{ $trigger }}</div>
    @else
        <x-button x-on:click="show()">Buka dialog</x-button>
    @endif

    <div
        x-cloak
        x-show="open"
        x-transition.opacity.duration.150ms
        x-on:click.self="close()"
        x-on:keydown.escape.window="close()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 p-4"
    >
        <section
            x-ref="dialog"
            x-on:keydown="trapFocus($event)"
            x-transition.scale.origin.center.duration.150ms
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title-{{ $name ?? 'dialog' }}"
            @if ($description) aria-describedby="modal-description-{{ $name ?? 'dialog' }}" @endif
            tabindex="-1"
            class="w-full max-w-lg rounded-card bg-surface p-5 shadow-overlay sm:p-6"
        >
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h2 id="modal-title-{{ $name ?? 'dialog' }}" class="text-lg font-semibold text-text">{{ $title }}</h2>
                    @if ($description)
                        <p id="modal-description-{{ $name ?? 'dialog' }}" class="text-sm text-text-muted">{{ $description }}</p>
                    @endif
                </div>
                <x-button variant="ghost" size="icon" aria-label="Tutup dialog" x-on:click="close()">
                    <x-icon name="close" class="size-5" />
                </x-button>
            </div>
            <div class="mt-5">{{ $slot }}</div>
        </section>
    </div>
</div>
