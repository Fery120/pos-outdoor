@extends('layouts.app')

@section('title', 'Ubah kategori · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-2xl flex-col gap-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-text">Ubah kategori</h1>
            <p class="text-sm text-text-muted">{{ $category->name }}</p>
        </header>
        <x-card>
            <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="flex flex-col gap-5">
                @csrf
                @method('PUT')
                @include('categories.partials.form', ['category' => $category])
            </form>
        </x-card>
    </div>
@endsection
