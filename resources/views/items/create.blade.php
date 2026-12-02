@extends('layouts.app')

@section('title', 'Tambah alat · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-text">Tambah alat</h1>
            <p class="text-sm text-text-muted">Masukkan informasi alat dan stok rental.</p>
        </header>
        <x-card>
            <form action="{{ route('admin.items.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf
                @include('items.partials.form', ['item' => null])
            </form>
        </x-card>
    </div>
@endsection
