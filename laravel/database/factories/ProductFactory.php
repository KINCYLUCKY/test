<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->paragraph(2),
            'price' => fake()->randomFloat(2, 500, 90000),
            'image' => null,
            'stock' => fake()->numberBetween(0, 50),
        ];
    }

    /**
     * Indicate that the product has no stock left.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => 0,
        ]);
    }

    /**
     * Indicate that the product is almost sold out.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock' => fake()->numberBetween(1, 3),
        ]);
    }
}
