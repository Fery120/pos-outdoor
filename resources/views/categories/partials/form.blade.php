<x-input name="name" label="Nama kategori" value="{{ $category?->name }}" required />
@if ($errors->any())
    <div role="alert" class="flex flex-col gap-1 rounded-control border border-danger/30 bg-danger/10 p-3 text-sm text-danger">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
<div class="flex flex-wrap gap-3">
    <x-button type="submit">{{ $category ? 'Simpan perubahan' : 'Simpan kategori' }}</x-button>
    <a href="{{ route('categories.index') }}" class="inline-flex min-h-11 items-center rounded-control border border-border px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">Batal</a>
</div>
