@extends('layouts.app')

@section('title', 'Pengguna · '.config('app.name'))

@section('content')
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold text-text">Pengguna</h1>
                <p class="text-sm text-text-muted">Kelola akses admin dan kasir.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control border border-primary bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                <x-icon name="plus" class="size-5" />
                Tambah pengguna
            </a>
        </header>

        @if ($errors->has('user'))
            <p role="alert" class="rounded-control border border-danger/30 bg-danger/10 p-4 text-sm font-semibold text-danger">{{ $errors->first('user') }}</p>
        @endif

        <div class="overflow-hidden rounded-card border border-border bg-surface shadow-card">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left">
                    <thead class="bg-surface-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Nama</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Email</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Peran</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Status</th>
                            <th scope="col" class="px-4 py-3 text-sm font-semibold text-text">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($users as $user)
                            <tr>
                                <td class="px-4 py-3 text-sm font-semibold text-text">{{ $user->name }}</td>
                                <td class="px-4 py-3 text-sm text-text">{{ $user->email }}</td>
                                <td class="px-4 py-3 text-sm text-text">{{ $user->role->value === 'admin' ? 'Admin' : 'Kasir' }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :status="$user->is_active ? 'success' : 'cancelled'" :label="$user->is_active ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-primary hover:bg-primary/10">Ubah</a>
                                        @if ($user->is_active && ! $user->is(auth()->user()))
                                            <form action="{{ route('admin.users.deactivate', $user) }}" method="POST" onsubmit="return confirm('Nonaktifkan akun {{ $user->name }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger/10">Nonaktifkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-text-muted">Belum ada pengguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <ul class="flex flex-col divide-y divide-border md:hidden">
                @forelse ($users as $user)
                    <li class="flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-base font-semibold text-text">{{ $user->name }}</p>
                                <p class="break-all text-sm text-text-muted">{{ $user->email }}</p>
                            </div>
                            <x-badge :status="$user->is_active ? 'success' : 'cancelled'" :label="$user->is_active ? 'Aktif' : 'Nonaktif'" />
                        </div>
                        <p class="text-sm text-text-muted">{{ $user->role->value === 'admin' ? 'Admin' : 'Kasir' }}</p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-primary hover:bg-primary/10">Ubah</a>
                            @if ($user->is_active && ! $user->is(auth()->user()))
                                <form action="{{ route('admin.users.deactivate', $user) }}" method="POST" onsubmit="return confirm('Nonaktifkan akun {{ $user->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-semibold text-danger hover:bg-danger/10">Nonaktifkan</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="p-4 text-center text-sm text-text-muted">Belum ada pengguna.</li>
                @endforelse
            </ul>
        </div>

        <div>{{ $users->links() }}</div>
    </div>
@endsection
