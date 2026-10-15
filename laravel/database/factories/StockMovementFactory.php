<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The default is a delivery of stock into the shop, which is the most
     * common movement and keeps test data easy to reason about.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'type' => StockMovementType::In,
            'quantity' => fake()->numberBetween(1, 50),
            'reason' => fake()->sentence(4),
            'user_id' => User::factory(),
            'reference' => null,
        ];
    }

    /**
     * Stock taken off the shelf by hand.
     */
    public function out(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockMovementType::Out,
            'quantity' => abs((int) $attributes['quantity']),
        ]);
    }

    /**
     * A correction made by hand. The quantity is the signed change.
     */
    public function adjustment(int $quantity = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => StockMovementType::Adjustment,
            'quantity' => $quantity,
        ]);
    }
}
