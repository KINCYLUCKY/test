<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $buyingPrice = fake()->numberBetween(100, 20000);

        return [
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(),
            // Giving a factory instance creates the related record for us.
            'category_id' => Category::factory(),
            'supplier_id' => Supplier::factory(),
            'buying_price' => $buyingPrice,
            'selling_price' => $buyingPrice + (int) round($buyingPrice * 0.3),
            'stock_quantity' => fake()->numberBetween(10, 100),
            'reorder_level' => 5,
            'barcode' => fake()->unique()->ean13(),
            'image_path' => null,
            'is_active' => true,
        ];
    }

    /**
     * A product whose stock has reached its reorder level.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_quantity' => 3,
            'reorder_level' => 5,
        ]);
    }

    /**
     * A product that has been withdrawn from sale.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
