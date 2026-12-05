<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DebtPayment>
 */
class DebtPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'debt_id' => Debt::factory(),
            'amount' => fake()->numberBetween(100, 5000),
            'payment_method' => PaymentMethod::Cash,
            'user_id' => User::factory(),
            'notes' => null,
        ];
    }
}
