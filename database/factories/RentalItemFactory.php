<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Rental;
use App\Models\RentalItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalItem>
 */
class RentalItemFactory extends Factory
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
            'item_id' => Item::factory(),
            'qty' => fake()->numberBetween(1, 3),
            'daily_price' => fake()->numberBetween(10000, 250000),
            'days' => fake()->numberBetween(1, 7),
            'line_total' => fake()->numberBetween(10000, 5000000),
            'lost_qty' => 0,
            'damage_fee' => 0,
            'return_note' => null,
        ];
    }
}
