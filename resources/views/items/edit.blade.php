@extends('layouts.app')

@section('title', 'Ubah alat · '.config('app.name'))

@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-6">
        <header class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-text">Ubah alat</h1>
            <p class="text-sm text-text-muted">{{ $item->code }} · {{ $item->name }}</p>
        </header>
        <x-card>
            <form action="{{ route('admin.items.update', $item) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-5">
                @csrf
                @method('PUT')
                @include('items.partials.form', ['item' => $item])
            </form>
        </x-card>
    </div>
@endsection
