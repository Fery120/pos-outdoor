<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Rental;
use App\Models\RentalPhoto;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamRentalPhoto
{
    public function handle(User $user, Rental $rental, RentalPhoto $photo): StreamedResponse
    {
        abort_unless($photo->rental_id === $rental->id, 404);
        Gate::authorize('view', $photo);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($photo->path), 404);

        $stream = $disk->readStream($photo->path);
        abort_if($stream === false, 404);

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'rental_photo.viewed',
            'subject_type' => RentalPhoto::class,
            'subject_id' => $photo->id,
            'properties' => [
                'rental_id' => $rental->id,
                'type' => $photo->type->value,
            ],
            'created_at' => now(),
        ]);

        return response()->stream(
            function () use ($stream): void {
                fpassthru($stream);
                fclose($stream);
            },
            200,
            [
                'Content-Type' => 'image/jpeg',
                'Content-Disposition' => 'inline; filename="rental-photo.jpg"',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
