<?php

namespace App\Actions;

use App\Enums\RentalPhotoType;
use App\Models\ActivityLog;
use App\Models\Rental;
use App\Models\RentalPhoto;
use App\Models\User;
use App\Services\RentalPhotoStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class StoreRentalPhotos
{
    /**
     * @param  array<int, UploadedFile>  $uploads
     */
    public function handle(
        User $user,
        Rental $rental,
        RentalPhotoType $type,
        array $uploads,
        RentalPhotoStorage $photoStorage,
    ): void {
        $paths = $photoStorage->prepare($uploads);

        try {
            DB::transaction(function () use ($user, $rental, $type, $paths): void {
                foreach ($paths as $path) {
                    RentalPhoto::create([
                        'rental_id' => $rental->id,
                        'type' => $type,
                        'path' => $path,
                        'uploaded_by' => $user->id,
                    ]);
                }

                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'rental_photo.uploaded',
                    'subject_type' => Rental::class,
                    'subject_id' => $rental->id,
                    'properties' => [
                        'type' => $type->value,
                        'photo_count' => count($paths),
                    ],
                    'created_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            $photoStorage->delete($paths);
            throw $exception;
        }
    }
}
