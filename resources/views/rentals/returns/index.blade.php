@extends('layouts.app')

@section('title', 'Pengembalian · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header>
            <p class="text-sm font-semibold text-primary">Operasional</p>
            <h1 class="text-2xl font-bold text-text">Cari transaksi untuk pengembalian</h1>
            <p class="mt-1 text-sm text-text-muted">Cari dengan kode transaksi, nama pelanggan, atau nomor HP.</p>
        </header>

        <x-card>
            <form action="{{ route('returns.index') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
                <label for="q" class="sr-only">Kode transaksi, nama, atau nomor HP</label>
                <input id="q" name="q" value="{{ $search }}" type="search" class="min-h-12 min-w-0 flex-1 rounded-control border border-border bg-surface px-4 py-3 text-base text-text" placeholder="Kode transaksi, nama, atau nomor HP">
                <x-button type="submit" size="large">
                    <x-icon name="search" class="size-5" />
                    Cari transaksi
                </x-button>
            </form>
        </x-card>

        <x-card title="Transaksi sewa aktif" description="Pilih transaksi untuk melihat item, keterlambatan, dan memproses pengembalian.">
            @if ($rentals->isNotEmpty())
                <ul class="flex flex-col divide-y divide-border">
                    @foreach ($rentals as $rental)
                        <li class="flex flex-wrap items-center justify-between gap-4 py-4">
                            <div>
                                <a href="{{ route('rentals.show', $rental) }}" class="font-semibold text-primary hover:underline">{{ $rental->code }}</a>
                                <p class="text-sm text-text-muted">{{ $rental->customer->name }} · {{ $rental->customer->phone }}</p>
                                <p class="text-sm text-text-muted">Jatuh tempo {{ $rental->due_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if ($rental->isOverdue())
                                    <x-badge status="overdue" />
                                @else
                                    <x-badge status="active" />
                                @endif
                                <a href="{{ route('rentals.show', $rental) }}" class="inline-flex min-h-11 items-center justify-center rounded-control border border-primary px-4 py-2 text-sm font-semibold text-primary hover:bg-primary/10">Proses</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
                {{ $rentals->links() }}
            @else
                <x-empty-state
                    title="Tidak ada transaksi aktif yang cocok"
                    description="Periksa kembali kode transaksi, nama, atau nomor HP pelanggan."
                    icon="search"
                    class="border-0 px-3 py-6"
                />
            @endif
        </x-card>
    </div>
@endsection
