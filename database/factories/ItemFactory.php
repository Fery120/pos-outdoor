<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'code' => fake()->unique()->bothify('ITM-####'),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'daily_price' => fake()->numberBetween(10000, 250000),
            'stock_total' => fake()->numberBetween(1, 20),
            'replacement_cost' => fake()->numberBetween(100000, 5000000),
            'photo_path' => null,
            'is_active' => true,
        ];
    }
}
