<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\FoodItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FoodItem>
 */
class FoodItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(3, 25) * 100,
            'image' => null,
            'availability' => true,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(['availability' => false]);
    }
}
