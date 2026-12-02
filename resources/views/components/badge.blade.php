@props(['status', 'label' => null])

@php
    $styles = [
        'active' => 'bg-info/10 text-info border-info/20',
        'returned' => 'bg-success/10 text-success border-success/20',
        'overdue' => 'bg-danger/10 text-danger border-danger/20',
        'cancelled' => 'bg-surface-muted text-text-muted border-border',
        'success' => 'bg-success/10 text-success border-success/20',
        'warning' => 'bg-warning/10 text-warning border-warning/20',
        'danger' => 'bg-danger/10 text-danger border-danger/20',
        'info' => 'bg-info/10 text-info border-info/20',
    ];
    $labels = [
        'active' => 'Aktif',
        'returned' => 'Dikembalikan',
        'overdue' => 'Terlambat',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

<span {{ $attributes->class(['inline-flex min-h-7 items-center gap-2 rounded-full border px-3 py-1 text-sm font-semibold', $styles[$status] ?? $styles['info']]) }}>
    <span class="size-2 rounded-full bg-current" aria-hidden="true"></span>
    {{ $label ?? ($labels[$status] ?? ucfirst($status)) }}
</span>
