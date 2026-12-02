<div x-data="rentalPhotoUpload" class="flex flex-col gap-4">
    <div class="flex flex-wrap gap-3">
        <label class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-control border border-primary bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover focus-within:outline-offset-2">
            Ambil foto
            <input type="file" accept="image/*" capture="environment" multiple class="sr-only" x-on:change="processSelection($event)">
        </label>
        <label class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-control border border-border bg-surface px-4 py-2 text-sm font-semibold text-text hover:bg-surface-muted focus-within:outline-offset-2">
            Pilih dari galeri
            <input type="file" accept="image/*" multiple class="sr-only" x-on:change="processSelection($event)">
        </label>
    </div>

    <p class="text-sm text-text-muted">Maksimal 4 foto, masing-masing maksimal 5 MB. Foto akan dikompres dan disimpan secara privat.</p>
    <p x-cloak x-show="photoUploadError" role="alert" class="text-sm font-semibold text-danger" x-text="photoUploadError"></p>

    <ul x-cloak x-show="selectedPhotos.length" class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Pratinjau foto terpilih">
        <template x-for="photo in selectedPhotos" :key="photo.id">
            <li class="relative overflow-hidden rounded-control border border-border">
                <img x-bind:src="photo.preview" x-bind:alt="`Pratinjau ${photo.name}`" class="aspect-square w-full object-cover">
                <button
                    type="button"
                    x-on:click="removePhoto(photo.id)"
                    x-bind:aria-label="`Hapus ${photo.name}`"
                    class="absolute right-2 top-2 inline-flex size-11 items-center justify-center rounded-full bg-surface text-danger shadow-card focus-visible:outline-offset-2"
                >
                    <x-icon name="close" class="size-5" />
                </button>
                <p class="truncate px-2 py-1 text-sm text-text" x-text="photo.name"></p>
            </li>
        </template>
    </ul>
</div>
