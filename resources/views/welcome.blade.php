@extends('layouts.app')

@section('title', 'Beranda · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-1">
                <p class="text-sm font-semibold text-primary">Selamat datang</p>
                <h1 class="text-2xl font-bold text-text">Beranda</h1>
                <p class="text-sm text-text-muted">Ringkasan operasional penyewaan alat outdoor.</p>
            </div>
            <a href="{{ route('rentals.create') }}" class="inline-flex min-h-[52px] items-center justify-center gap-2 rounded-control border border-primary bg-primary px-5 py-3 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                <x-icon name="plus" class="size-5" />
                Sewa baru
            </a>
        </header>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan">
            <x-stat-card label="Sewa aktif" :value="number_format($activeCount, 0, ',', '.')" icon="receipt" description="Transaksi yang belum dikembalikan" />
            <x-stat-card label="Jatuh tempo hari ini" :value="number_format($dueTodayCount, 0, ',', '.')" icon="clock" description="Jatuh tempo yang belum lewat" />
            <x-stat-card label="Terlambat" :value="number_format($overdueCount, 0, ',', '.')" icon="alert" description="Lewat dari waktu kembali" />
            <x-stat-card label="Pendapatan hari ini" :value="'Rp '.number_format($revenueToday, 0, ',', '.')" icon="chart" description="Tidak termasuk deposit" />
            <x-stat-card label="Stok kritis" :value="number_format($lowAvailabilityItems->count(), 0, ',', '.')" icon="box" description="Alat dengan tersedia ≤ 1" />
        </section>

        <x-card title="Alat dengan ketersediaan rendah" description="Alat aktif dengan jumlah tersedia satu unit atau kurang.">
            @if ($lowAvailabilityItems->isNotEmpty())
                <ul class="flex flex-col divide-y divide-border">
                    @foreach ($lowAvailabilityItems as $item)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-semibold text-text">{{ $item->name }}</p>
                                <p class="text-sm text-text-muted">{{ $item->code }} · stok total {{ $item->stock_total }}</p>
                            </div>
                            <x-badge :status="$item->available_qty === 0 ? 'danger' : 'warning'" :label="'Tersedia '.$item->available_qty" />
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state
                    title="Stok alat aman"
                    description="Tidak ada alat aktif yang memiliki satu unit atau kurang."
                    icon="check"
                    class="border-0 px-3 py-6"
                />
            @endif
        </x-card>

        <x-card title="Transaksi terbaru" description="Delapan transaksi terakhir yang tercatat.">
            @if ($recentRentals->isNotEmpty())
                <ul class="flex flex-col divide-y divide-border">
                    @foreach ($recentRentals as $rental)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('rentals.show', $rental) }}" class="font-semibold text-primary hover:underline">{{ $rental->code }}</a>
                                <p class="truncate text-sm text-text-muted">{{ $rental->customer->name }} · {{ $rental->created_at->timezone(config('app.timezone'))->format('d M Y H:i') }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-badge :status="$rental->status->value" />
                                <x-money :amount="$rental->grand_total" class="font-semibold text-text" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state
                    title="Belum ada transaksi"
                    description="Transaksi sewa terbaru akan tampil di sini."
                    icon="receipt"
                    class="border-0 px-3 py-6"
                />
            @endif
            <div class="mt-4 flex justify-end">
                <a href="{{ route('rentals.index') }}" class="text-sm font-semibold text-primary hover:underline">Lihat semua transaksi</a>
            </div>
        </x-card>
    </div>
@endsection
