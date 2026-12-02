<div
    x-data="toastNotifications()"
    x-on:toast.window="show($event.detail)"
    x-cloak
    x-show="visible"
    x-transition.opacity.duration.150ms
    class="fixed right-4 top-20 z-[60] w-[calc(100%-2rem)] max-w-sm"
>
    <div
        class="flex items-start gap-3 rounded-card border border-border bg-surface p-4 shadow-overlay"
        :class="type === 'error' ? 'border-danger' : 'border-success'"
        x-bind:role="type === 'error' ? 'alert' : 'status'"
        aria-live="polite"
        aria-atomic="true"
    >
        <span class="mt-0.5" :class="type === 'error' ? 'text-danger' : 'text-success'">
            <x-icon name="check" class="size-5" x-show="type !== 'error'" />
            <x-icon name="alert" class="size-5" x-show="type === 'error'" />
        </span>
        <p class="min-w-0 flex-1 text-sm font-semibold text-text" x-text="message"></p>
        <button type="button" class="inline-flex size-8 shrink-0 items-center justify-center rounded-control text-text-muted hover:bg-surface-muted" aria-label="Tutup notifikasi" x-on:click="close()">
            <x-icon name="close" class="size-5" />
        </button>
    </div>
</div>

@if (session('success'))
    <div class="sr-only" x-data x-init="$dispatch('toast', { type: 'success', message: @js(session('success')) })"></div>
@endif
@if (session('error'))
    <div class="sr-only" x-data x-init="$dispatch('toast', { type: 'error', message: @js(session('error')) })"></div>
@endif
