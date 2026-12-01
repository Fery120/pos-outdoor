<?php

namespace Database\Factories;

use App\Enums\RentalPhotoType;
use App\Models\Rental;
use App\Models\RentalPhoto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RentalPhoto>
 */
class RentalPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory(),
            'type' => RentalPhotoType::Collateral,
            'path' => Str::random(40).'.jpg',
            'uploaded_by' => User::factory(),
        ];
    }
}
