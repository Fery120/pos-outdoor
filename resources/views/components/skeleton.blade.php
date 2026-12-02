@props(['lines' => 3])

<div {{ $attributes->class(['animate-pulse motion-reduce:animate-none']) }} aria-hidden="true">
    @for ($line = 0; $line < $lines; $line++)
        <div class="mb-3 h-4 rounded-control bg-border last:mb-0" style="width: {{ $line === $lines - 1 ? '62%' : '100%' }}"></div>
    @endfor
</div>
