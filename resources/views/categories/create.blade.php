@extends('layouts.app')

@section('title', 'Tambah kategori · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-2xl flex-col gap-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-text">Tambah kategori</h1>
            <p class="text-sm text-text-muted">Nama kategori akan dibuatkan slug secara otomatis.</p>
        </header>
        <x-card>
            <form action="{{ route('admin.categories.store') }}" method="POST" class="flex flex-col gap-5">
                @csrf
                @include('categories.partials.form', ['category' => null])
            </form>
        </x-card>
    </div>
@endsection
