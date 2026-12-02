<div class="grid gap-5 sm:grid-cols-2">
    <x-input name="code" label="Kode unik" value="{{ $item?->code }}" required />
    <x-input name="name" label="Nama alat" value="{{ $item?->name }}" required />
    <x-select name="category_id" label="Kategori" required>
        <option value="">Pilih kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) old('category_id', $item?->category_id) === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
    </x-select>
    <x-input name="daily_price" label="Harga per hari (rupiah)" type="number" inputmode="numeric" min="0" step="1" value="{{ $item?->daily_price }}" required />
    <x-input name="stock_total" label="Stok total" type="number" inputmode="numeric" min="0" step="1" value="{{ $item?->stock_total ?? 0 }}" required />
    <x-input name="replacement_cost" label="Biaya ganti rugi (rupiah)" type="number" inputmode="numeric" min="0" step="1" value="{{ $item?->replacement_cost }}" required />
    <x-select name="is_active" label="Status" required>
        <option value="1" @selected(old('is_active', $item?->is_active === false ? '0' : '1') === '1')>Aktif</option>
        <option value="0" @selected(old('is_active', $item?->is_active === false ? '0' : '1') === '0')>Nonaktif</option>
    </x-select>
    <div class="flex flex-col gap-2 sm:col-span-2">
        <label for="photo" class="text-sm font-semibold text-text">Foto alat (opsional)</label>
        <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="min-h-11 w-full rounded-control border border-border bg-surface px-3 py-2 text-base text-text">
        <p class="text-sm text-text-muted">Format JPG, PNG, atau WebP. Ukuran maksimal 5 MB.</p>
        @error('photo')<p class="text-sm font-semibold text-danger">{{ $message }}</p>@enderror
        @if ($item?->photo_path)
            <img src="{{ Storage::disk('public')->url($item->photo_path) }}" alt="Foto {{ $item->name }}" class="size-24 rounded-control border border-border object-cover">
        @endif
    </div>
</div>
<x-textarea name="description" label="Deskripsi" :value="$item?->description" rows="4" />
@if ($errors->any())
    <div role="alert" class="flex flex-col gap-1 rounded-control border border-danger/30 bg-danger/10 p-3 text-sm text-danger">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
<div class="flex flex-wrap gap-3">
    <x-button type="submit">{{ $item ? 'Simpan perubahan' : 'Simpan alat' }}</x-button>
    <a href="{{ route('items.index') }}" class="inline-flex min-h-11 items-center rounded-control border border-border px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted">Batal</a>
</div>
