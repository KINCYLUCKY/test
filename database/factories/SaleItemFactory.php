<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaleItem>
 */
class SaleItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = fake()->numberBetween(100, 20000);

        return [
            // Creating an item creates its sale and product unless they are
            // supplied, e.g. SaleItem::factory()->for($sale)->create().
            'sale_id' => Sale::factory(),
            'product_id' => Product::factory(),
            // Snapshot of the name at the time of sale.
            'product_name' => ucfirst(fake()->words(3, true)),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'buying_price' => (int) round($unitPrice * 0.7),
            'subtotal' => $quantity * $unitPrice,
        ];
    }
}
