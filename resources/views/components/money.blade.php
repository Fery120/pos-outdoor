@props(['amount'])

<span {{ $attributes->class(['whitespace-nowrap tabular-nums']) }}>Rp {{ number_format((int) $amount, 0, ',', '.') }}</span>
