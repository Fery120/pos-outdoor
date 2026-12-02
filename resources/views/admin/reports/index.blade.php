@extends('layouts.app')

@section('title', 'Laporan · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header>
            <p class="text-sm font-semibold text-primary">Analisis usaha</p>
            <h1 class="text-2xl font-bold text-text">Laporan</h1>
            <p class="mt-1 text-sm text-text-muted">Pendapatan hanya menghitung pembayaran tagihan, tidak termasuk uang deposit.</p>
        </header>

        <x-card>
            <form action="{{ route('admin.reports.index') }}" method="GET" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-select name="period" label="Kelompok pendapatan">
                    <option value="day" @selected($period === 'day')>Per hari</option>
                    <option value="month" @selected($period === 'month')>Per bulan</option>
                </x-select>
                <div class="flex flex-col gap-2">
                    <label for="date_from" class="text-sm font-semibold text-text">Tanggal mulai</label>
                    <input id="date_from" name="date_from" type="date" value="{{ $dateFrom }}" class="min-h-11 rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                </div>
                <div class="flex flex-col gap-2">
                    <label for="date_to" class="text-sm font-semibold text-text">Tanggal akhir</label>
                    <input id="date_to" name="date_to" type="date" value="{{ $dateTo }}" class="min-h-11 rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
                </div>
                @foreach ($errors->all() as $error)
                    <p role="alert" class="text-sm font-semibold text-danger sm:col-span-2 lg:col-span-4">{{ $error }}</p>
                @endforeach
                <div class="flex items-end">
                    <x-button type="submit">Tampilkan laporan</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Pendapatan per {{ $period === 'month' ? 'bulan' : 'hari' }} dan metode pembayaran">
            <p class="mb-4 text-sm text-text-muted">Hanya pembayaran bertipe tagihan; deposit tidak dihitung sebagai pendapatan.</p>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Periode</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Metode</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($revenueByPeriod as $row)
                            <tr>
                                <td class="px-4 py-3 text-sm text-text">{{ $row['period'] }}</td>
                                <td class="px-4 py-3 text-sm text-text">{{ match ($row['method']) {
                                    'cash' => 'Tunai',
                                    'transfer' => 'Transfer',
                                    default => 'QRIS',
                                } }}</td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$row['total']" class="font-semibold text-text" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-text-muted">Belum ada pendapatan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Alat terlaris" description="Diurutkan berdasarkan jumlah unit yang disewakan. Transaksi batal tidak dihitung.">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Alat</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Unit disewa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($bestSellingItems as $item)
                            <tr>
                                <td class="px-4 py-3"><span class="font-semibold text-text">{{ $item->name }}</span><span class="ml-2 text-sm text-text-muted">{{ $item->code }}</span></td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums text-text">{{ number_format((int) $item->rented_quantity, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-8 text-center text-sm text-text-muted">Belum ada alat yang disewakan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Kas harian" description="Pembayaran sewa per metode dan arus deposit ditampilkan terpisah. Deposit tidak masuk ke pendapatan.">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Tanggal</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Tunai</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Transfer</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">QRIS</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Deposit masuk</th>
                            <th scope="col" class="border-b border-border px-4 py-3 text-right text-sm font-semibold text-text">Deposit keluar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($dailyCash as $row)
                            <tr>
                                <td class="px-4 py-3 text-sm text-text">{{ \Illuminate\Support\Carbon::parse($row['date'])->timezone(config('app.timezone'))->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$row['cash']" /></td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$row['transfer']" /></td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$row['qris']" /></td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$row['deposit_in']" /></td>
                                <td class="px-4 py-3 text-right"><x-money :amount="$row['deposit_refund']" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-text-muted">Belum ada arus kas pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
