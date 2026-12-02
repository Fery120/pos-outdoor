<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Rental;
use App\Models\User;

class RentalPolicy
{
    public function uploadPhotos(User $user, Rental $rental): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Admin, UserRole::Cashier], true);
    }

    public function returnRental(User $user, Rental $rental): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Admin, UserRole::Cashier], true);
    }

    public function extend(User $user, Rental $rental): bool
    {
        return $user->is_active
            && in_array($user->role, [UserRole::Admin, UserRole::Cashier], true);
    }
}
