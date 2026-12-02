<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\RentalPhoto;
use App\Models\User;

class RentalPhotoPolicy
{
    public function view(User $user, RentalPhoto $photo): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Admin, UserRole::Cashier], true);
    }

    public function uploadPhotos(User $user, Rental $rental): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Admin, UserRole::Cashier], true);
    }
}
