@extends('layouts.app')

@section('title', 'Profil dan kata sandi · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-text">Profil dan kata sandi</h1>
            <p class="text-sm text-text-muted">Perbarui kata sandi akun Anda.</p>
        </header>

        <x-card title="Informasi akun">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <dt class="text-sm font-semibold text-text-muted">Nama</dt>
                    <dd class="text-base text-text">{{ $user->name }}</dd>
                </div>
                <div class="flex flex-col gap-1">
                    <dt class="text-sm font-semibold text-text-muted">Email</dt>
                    <dd class="text-base text-text">{{ $user->email }}</dd>
                </div>
                <div class="flex flex-col gap-1">
                    <dt class="text-sm font-semibold text-text-muted">Peran</dt>
                    <dd class="text-base text-text">{{ $user->role->value === 'admin' ? 'Admin' : 'Kasir' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Ganti kata sandi" description="Gunakan kata sandi baru minimal 12 karakter.">
            <form action="{{ route('profile.password.update') }}" method="POST" class="flex flex-col gap-5">
                @csrf
                @method('PUT')
                <x-input name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" required />
                <x-input name="password" label="Kata sandi baru" type="password" autocomplete="new-password" required />
                <x-input name="password_confirmation" label="Konfirmasi kata sandi baru" type="password" autocomplete="new-password" required />
                <div>
                    <x-button type="submit">Simpan kata sandi</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
