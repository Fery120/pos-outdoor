@props(['columns', 'rows'])

<div {{ $attributes->class(['overflow-hidden rounded-card border border-border bg-surface shadow-card']) }}>
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full border-collapse text-left">
            <thead class="sticky top-0 bg-surface-muted">
                <tr>
                    @foreach ($columns as $column)
                        <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($rows as $row)
                    <tr class="hover:bg-surface-muted">
                        @foreach ($columns as $column)
                            <td class="px-4 py-3 text-sm text-text">
                                @if (! empty($column['money']))
                                    <x-money :amount="data_get($row, $column['key'], 0)" />
                                @else
                                    {{ data_get($row, $column['key'], '—') }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" class="px-4 py-8 text-center text-sm text-text-muted">Belum ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <ul class="flex flex-col divide-y divide-border md:hidden">
        @forelse ($rows as $row)
            <li class="flex flex-col gap-2 p-4">
                @foreach ($columns as $column)
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-sm font-semibold text-text-muted">{{ $column['label'] }}</span>
                        <span class="text-right text-sm text-text">
                            @if (! empty($column['money']))
                                <x-money :amount="data_get($row, $column['key'], 0)" />
                            @else
                                {{ data_get($row, $column['key'], '—') }}
                            @endif
                        </span>
                    </div>
                @endforeach
            </li>
        @empty
            <li class="p-4 text-center text-sm text-text-muted">Belum ada data.</li>
        @endforelse
    </ul>
</div>
