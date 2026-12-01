<?php

namespace Database\Factories;

use App\Enums\CollateralType;
use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startAt = now();

        return [
            'code' => fake()->unique()->bothify('RNT-########'),
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'status' => RentalStatus::Active,
            'start_at' => $startAt,
            'due_at' => $startAt->copy()->addDay(),
            'returned_at' => null,
            'duration_days' => 1,
            'subtotal' => 0,
            'discount' => 0,
            'late_fee' => 0,
            'damage_fee' => 0,
            'grand_total' => 0,
            'deposit_amount' => 0,
            'collateral_type' => CollateralType::Ktp,
            'collateral_note' => null,
            'consent_at' => null,
            'collateral_returned_at' => null,
            'notes' => null,
            'cancelled_at' => null,
            'cancel_reason' => null,
        ];
    }
}
