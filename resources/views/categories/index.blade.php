@extends('layouts.app')

@section('title', 'Kategori · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold text-text">Kategori alat</h1>
                <p class="text-sm text-text-muted">Kelompokkan katalog alat agar mudah dicari.</p>
            </div>
            @can('manage-users')
                <a href="{{ route('admin.categories.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control border border-primary bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                    <x-icon name="plus" class="size-5" />
                    Tambah kategori
                </a>
            @endcan
        </header>

        @if ($errors->has('category'))
            <p role="alert" class="rounded-control border border-danger/30 bg-danger/10 p-4 text-sm font-semibold text-danger">{{ $errors->first('category') }}</p>
        @endif

        <div class="overflow-hidden rounded-card border border-border bg-surface shadow-card">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Nama kategori</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Jumlah alat</th>
                            @can('manage-users')
                                <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Aksi</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($categories as $category)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-text">{{ $category->name }}</td>
                                <td class="px-4 py-3 text-sm tabular-nums text-text">{{ $category->items_count }}</td>
                                @can('manage-users')
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-primary hover:bg-primary/10">Ubah</a>
                                            @if ($category->items_count === 0)
                                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger/10">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('manage-users') ? 3 : 2 }}" class="px-4 py-8 text-center text-sm text-text-muted">Belum ada kategori.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <ul class="flex flex-col divide-y divide-border md:hidden">
                @forelse ($categories as $category)
                    <li class="flex items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-semibold text-text">{{ $category->name }}</p>
                            <p class="text-sm text-text-muted">{{ $category->items_count }} alat</p>
                        </div>
                        @can('manage-users')
                            <div class="flex gap-1">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-primary">Ubah</a>
                                @if ($category->items_count === 0)
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endcan
                    </li>
                @empty
                    <li class="p-4 text-center text-sm text-text-muted">Belum ada kategori.</li>
                @endforelse
            </ul>
        </div>
        <div>{{ $categories->links() }}</div>
    </div>
@endsection
