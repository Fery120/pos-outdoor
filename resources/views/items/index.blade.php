@extends('layouts.app')

@section('title', 'Katalog alat · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold text-text">Katalog alat</h1>
                <p class="text-sm text-text-muted">Cari alat, cek stok tersedia, dan kelola katalog rental.</p>
            </div>
            @can('manage-users')
                <a href="{{ route('admin.items.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control border border-primary bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                    <x-icon name="plus" class="size-5" />
                    Tambah alat
                </a>
            @endcan
        </header>

        <x-card>
            <form action="{{ route('items.index') }}" method="GET" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(14rem,2fr)_minmax(12rem,1fr)_minmax(10rem,1fr)_auto] lg:items-end">
                <div class="relative">
                    <label for="q" class="mb-2 block text-sm font-semibold text-text">Cari alat</label>
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-11 size-5 text-text-muted" />
                    <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Nama atau kode alat" class="min-h-11 w-full rounded-control border border-border bg-surface py-2 pl-10 pr-3 text-base text-text placeholder:text-text-muted">
                </div>
                <x-select name="category_id" label="Kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select>
                <x-select name="status" label="Status">
                    <option value="">Semua status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </x-select>
                <div class="flex gap-2">
                    <x-button type="submit">Terapkan</x-button>
                    <a href="{{ route('items.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-control border border-border px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">Reset</a>
                </div>
            </form>
        </x-card>

        <div class="overflow-hidden rounded-card border border-border bg-surface shadow-card">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Alat</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Kategori</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Harga / hari</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Stok</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Tersedia sekarang</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Status</th>
                            @can('manage-users')
                                <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Aksi</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($items as $item)
                            <tr class="hover:bg-surface-muted/60">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($item->photo_path)
                                            <img src="{{ Storage::disk('public')->url($item->photo_path) }}" alt="" class="size-11 shrink-0 rounded-control border border-border object-cover">
                                        @endif
                                        <div>
                                            <p class="font-semibold text-text">{{ $item->name }}</p>
                                            <p class="text-sm text-text-muted">{{ $item->code }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm text-text">{{ $item->category->name }}</td>
                                <td class="px-4 py-3 text-sm text-text"><x-money :amount="$item->daily_price" /></td>
                                <td class="px-4 py-3 text-sm tabular-nums text-text">{{ $item->stock_total }}</td>
                                <td class="px-4 py-3 text-sm font-semibold tabular-nums text-text">{{ max(0, $item->stock_total - (int) $item->active_rented_qty) }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :status="$item->is_active ? 'success' : 'cancelled'" :label="$item->is_active ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                @can('manage-users')
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.items.edit', $item) }}" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-primary hover:bg-primary/10">Ubah</a>
                                            <form action="{{ route('admin.items.destroy', $item) }}" method="POST" onsubmit="return confirm('{{ $item->rental_items_count > 0 ? 'Alat ini punya riwayat sewa dan akan dinonaktifkan. Lanjutkan?' : 'Hapus alat ini secara permanen?' }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger/10">
                                                    {{ $item->rental_items_count > 0 ? 'Nonaktifkan' : 'Hapus' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->can('manage-users') ? 7 : 6 }}" class="px-4 py-10 text-center">
                                    <x-empty-state title="Alat tidak ditemukan" description="Coba ubah kata pencarian atau filter yang dipilih." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <ul class="flex flex-col divide-y divide-border md:hidden">
                @forelse ($items as $item)
                    <li class="flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($item->photo_path)
                                    <img src="{{ Storage::disk('public')->url($item->photo_path) }}" alt="" class="size-12 shrink-0 rounded-control border border-border object-cover">
                                @endif
                                <div class="min-w-0">
                                    <p class="font-semibold text-text">{{ $item->name }}</p>
                                    <p class="text-sm text-text-muted">{{ $item->code }} · {{ $item->category->name }}</p>
                                </div>
                            </div>
                            <x-badge :status="$item->is_active ? 'success' : 'cancelled'" :label="$item->is_active ? 'Aktif' : 'Nonaktif'" />
                        </div>
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div><p class="text-text-muted">Harga / hari</p><x-money :amount="$item->daily_price" class="font-semibold text-text" /></div>
                            <div><p class="text-text-muted">Tersedia sekarang</p><p class="font-semibold tabular-nums text-text">{{ max(0, $item->stock_total - (int) $item->active_rented_qty) }} dari {{ $item->stock_total }}</p></div>
                        </div>
                        @can('manage-users')
                            <div class="flex flex-wrap gap-2 border-t border-border pt-2">
                                <a href="{{ route('admin.items.edit', $item) }}" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-primary hover:bg-primary/10">Ubah</a>
                                <form action="{{ route('admin.items.destroy', $item) }}" method="POST" onsubmit="return confirm('{{ $item->rental_items_count > 0 ? 'Alat ini punya riwayat sewa dan akan dinonaktifkan. Lanjutkan?' : 'Hapus alat ini secara permanen?' }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger/10">{{ $item->rental_items_count > 0 ? 'Nonaktifkan' : 'Hapus' }}</button>
                                </form>
                            </div>
                        @endcan
                    </li>
                @empty
                    <li class="p-6"><x-empty-state title="Alat tidak ditemukan" description="Coba ubah kata pencarian atau filter yang dipilih." /></li>
                @endforelse
            </ul>
        </div>

        <div>{{ $items->links() }}</div>
    </div>
@endsection
