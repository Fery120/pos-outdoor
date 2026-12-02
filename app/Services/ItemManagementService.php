<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ItemManagementService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $photo = null): Item
    {
        $photoPath = $this->storePhoto($photo);

        try {
            return DB::transaction(function () use ($data, $photoPath): Item {
                return Item::create([...$data, 'photo_path' => $photoPath]);
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Item $item, array $data, ?UploadedFile $photo = null): void
    {
        $newPhotoPath = $this->storePhoto($photo);

        try {
            $oldPhotoPath = DB::transaction(function () use ($item, $data, $newPhotoPath): ?string {
                $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->getKey());
                $rentedQuantity = $lockedItem->rentalItems()
                    ->whereHas('rental', fn (Builder $query) => $query->active())
                    ->sum('qty');

                if ((int) $data['stock_total'] < (int) $rentedQuantity) {
                    throw ValidationException::withMessages([
                        'stock_total' => 'Stok total tidak boleh lebih sedikit dari jumlah alat yang sedang disewa.',
                    ]);
                }

                $previousPhotoPath = $lockedItem->photo_path;
                $lockedItem->fill($data);

                if ($newPhotoPath !== null) {
                    $lockedItem->photo_path = $newPhotoPath;
                }

                $lockedItem->save();

                return $newPhotoPath === null ? null : $previousPhotoPath;
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath !== null) {
            Storage::disk('public')->delete($oldPhotoPath);
        }
    }

    public function delete(Item $item): bool
    {
        $result = DB::transaction(function () use ($item): array {
            $lockedItem = Item::query()->lockForUpdate()->findOrFail($item->getKey());

            if ($lockedItem->rentalItems()->exists()) {
                $lockedItem->update(['is_active' => false]);

                return ['deleted' => false, 'photo_path' => null];
            }

            $photoPath = $lockedItem->photo_path;
            $lockedItem->forceDelete();

            return ['deleted' => true, 'photo_path' => $photoPath];
        });

        if (! $result['deleted']) {
            return false;
        }

        if ($result['photo_path'] !== null) {
            Storage::disk('public')->delete($result['photo_path']);
        }

        return true;
    }

    private function storePhoto(?UploadedFile $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        $path = $photo->store('items', 'public');

        if ($path === false) {
            throw new RuntimeException('Foto alat gagal disimpan ke disk public.');
        }

        return $path;
    }
}
