<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'user_id' => User::factory(),
            'type' => PaymentType::Payment,
            'method' => PaymentMethod::Cash,
            'amount' => fake()->numberBetween(10000, 5000000),
            'paid_at' => now(),
            'reference' => null,
            'notes' => null,
        ];
    }
}
