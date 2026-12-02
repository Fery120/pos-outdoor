@extends('layouts.app')

@section('title', 'Tambah pengguna · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-text">Tambah pengguna</h1>
            <p class="text-sm text-text-muted">Buat akun baru untuk admin atau kasir.</p>
        </header>
        <x-card>
            <form action="{{ route('admin.users.store') }}" method="POST" class="flex flex-col gap-5">
                @csrf
                <x-input name="name" label="Nama" value="{{ old('name') }}" autocomplete="name" required />
                <x-input name="email" label="Email" type="email" value="{{ old('email') }}" autocomplete="email" required />
                <x-input name="password" label="Kata sandi" type="password" autocomplete="new-password" required hint="Minimal 12 karakter." />
                <x-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" required />
                <x-select name="role" label="Peran">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', 'cashier') === $role->value)>{{ $role->value === 'admin' ? 'Admin' : 'Kasir' }}</option>
                    @endforeach
                </x-select>
                <x-select name="is_active" label="Status">
                    <option value="1" @selected(old('is_active', '1') === '1')>Aktif</option>
                    <option value="0" @selected(old('is_active') === '0')>Nonaktif</option>
                </x-select>
                @if ($errors->any())
                    <div role="alert" class="flex flex-col gap-1 rounded-control border border-danger/30 bg-danger/10 p-3 text-sm text-danger">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                <div class="flex flex-wrap gap-3">
                    <x-button type="submit">Simpan pengguna</x-button>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center rounded-control border border-border px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">Batal</a>
                </div>
            </form>
        </x-card>
    </div>
@endsection
