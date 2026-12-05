<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Defaults to a completed cash sale to a walk-in customer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(500, 50000);
        $vatAmount = (int) round($subtotal * 0.16);
        $total = $subtotal + $vatAmount;

        return [
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.fake()->unique()->numberBetween(1, 999999),
            'customer_id' => null,
            'user_id' => User::factory(),
            'subtotal' => $subtotal,
            'discount' => 0,
            'vat_amount' => $vatAmount,
            'total' => $total,
            'payment_method' => PaymentMethod::Cash,
            'amount_paid' => $total,
            'change_given' => 0,
            'status' => SaleStatus::Completed,
        ];
    }

    /**
     * A sale settled by M-Pesa.
     */
    public function mpesa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::Mpesa,
        ]);
    }

    /**
     * A credit sale: nothing was paid at the till, so a debt is expected.
     */
    public function credit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_method' => PaymentMethod::Credit,
            'amount_paid' => 0,
            'change_given' => 0,
        ]);
    }

    /**
     * A sale that was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SaleStatus::Cancelled,
        ]);
    }
}
