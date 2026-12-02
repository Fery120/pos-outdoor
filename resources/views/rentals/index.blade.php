@extends('layouts.app')

@section('title', 'Transaksi · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-1">
                <p class="text-sm font-semibold text-primary">Operasional</p>
                <h1 class="text-2xl font-bold text-text">Daftar transaksi</h1>
                <p class="text-sm text-text-muted">Cari dan saring transaksi sewa.</p>
            </div>
            <a href="{{ route('rentals.export', request()->query()) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control border border-border bg-surface px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">
                <x-icon name="download" class="size-5" />
                Export CSV
            </a>
        </header>

        <x-card>
            <form action="{{ route('rentals.index') }}" method="GET" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
                <div class="flex flex-col gap-2 xl:col-span-2">
                    <label for="q" class="text-sm font-semibold text-text">Cari transaksi atau pelanggan</label>
                    <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" type="search" class="min-h-11 rounded-control border border-border bg-surface px-3 py-2 text-base text-text" placeholder="Kode, nama, atau nomor HP">
                </div>
                <div class="flex flex-col gap-2">
                    <label for="code" class="text-sm font-semibold text-text">Kode transaksi</label>
                    <input id="code" name="code" value="{{ $filters['code'] ?? '' }}" type="search" class="min-h-11 rounded-control border border-border bg-surface px-3 py-2 text-base text-text" placeholder="RNT-...">
                </div>
                <div class="flex flex-col gap-2">
                    <label for="customer" class="text-sm font-semibold text-text">Pelanggan</label>
                    <input id="customer" name="customer" value="{{ $filters['customer'] ?? '' }}" type="search" class="min-h-11 rounded-control border border-border bg-surface px-3 py-2 text-base text-text" placeholder="Nama atau HP">
                </div>
                <x-select name="status" label="Status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ match ($status->value) {
                                'active' => 'Aktif',
                                'returned' => 'Dikembalikan',
                                default => 'Dibatalkan',
                            } }}
                        </option>
                    @endforeach
                </x-select>
                <div class="grid grid-cols-2 gap-3 sm:col-span-2 xl:col-span-2">
                    <div class="flex flex-col gap-2">
                        <label for="date_from" class="text-sm font-semibold text-text">Mulai dari</label>
                        <input id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" type="date" class="min-h-11 min-w-0 rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="date_to" class="text-sm font-semibold text-text">Sampai</label>
                        <input id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" type="date" class="min-h-11 min-w-0 rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                    </div>
                </div>
                @foreach ($errors->all() as $error)
                    <p role="alert" class="text-sm font-semibold text-danger sm:col-span-2 xl:col-span-6">{{ $error }}</p>
                @endforeach
                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 xl:col-span-6">
                    <x-button type="submit">Terapkan filter</x-button>
                    <a href="{{ route('rentals.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-control border border-border bg-surface px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">Reset</a>
                </div>
            </form>
        </x-card>

        <div class="flex items-center justify-between gap-3">
            <p class="text-sm text-text-muted">Menampilkan {{ $rentals->count() }} dari {{ $rentals->total() }} transaksi.</p>
        </div>

        <div class="overflow-hidden rounded-card border border-border bg-surface shadow-card">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full border-collapse text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Transaksi</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Pelanggan</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Jatuh tempo</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Status</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($rentals as $rental)
                            <tr class="hover:bg-surface-muted">
                                <td class="px-4 py-3">
                                    <a href="{{ route('rentals.show', $rental) }}" class="font-semibold text-primary hover:underline">{{ $rental->code }}</a>
                                    <p class="text-sm text-text-muted">{{ $rental->created_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-text">{{ $rental->customer->name }}</p>
                                    <p class="text-sm text-text-muted">{{ $rental->customer->phone }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm text-text">{{ $rental->due_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3"><x-badge :status="$rental->status->value" /></td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$rental->grand_total" class="font-semibold text-text" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10"><x-empty-state title="Transaksi tidak ditemukan" description="Ubah kata kunci atau filter untuk mencoba lagi." icon="search" class="border-0 px-3 py-4" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <ul class="flex flex-col divide-y divide-border md:hidden">
                @forelse ($rentals as $rental)
                    <li class="flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <a href="{{ route('rentals.show', $rental) }}" class="font-semibold text-primary hover:underline">{{ $rental->code }}</a>
                                <p class="text-sm text-text-muted">{{ $rental->customer->name }} · {{ $rental->customer->phone }}</p>
                            </div>
                            <x-badge :status="$rental->status->value" />
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-text-muted">Jatuh tempo {{ $rental->due_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</span>
                            <x-money :amount="$rental->grand_total" class="font-semibold text-text" />
                        </div>
                    </li>
                @empty
                    <li class="p-4"><x-empty-state title="Transaksi tidak ditemukan" description="Ubah kata kunci atau filter untuk mencoba lagi." icon="search" class="border-0 px-3 py-4" /></li>
                @endforelse
            </ul>
        </div>

        {{ $rentals->links() }}
    </div>
@endsection
