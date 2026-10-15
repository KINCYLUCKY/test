<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 1000, 90000);

        return [
            'order_number' => 'ORD-'.fake()->unique()->numerify('2026-####'),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => '+254 7'.fake()->numerify('## ### ###'),
            'delivery_address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Nairobi', 'Kisumu', 'Mombasa', 'Nakuru', 'Eldoret']),
            'notes' => fake()->optional()->sentence(),
            'total_amount' => $subtotal,
            'status' => fake()->randomElement(Order::statuses()),
        ];
    }

    /**
     * Indicate that the order has not been processed yet.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Order::STATUS_PENDING,
        ]);
    }
}
