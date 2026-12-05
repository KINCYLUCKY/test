<?php

namespace Database\Factories;

use App\Enums\DebtStatus;
use App\Models\Customer;
use App\Models\Debt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Debt>
 */
class DebtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(500, 20000);

        return [
            'customer_id' => Customer::factory(),
            // Most debts start from a credit sale, but the factory leaves the
            // link out so a test can raise a debt on its own.
            'sale_id' => null,
            'original_amount' => $amount,
            'amount_paid' => 0,
            'balance' => $amount,
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => DebtStatus::Unpaid,
        ];
    }

    /**
     * A debt that has been partly settled.
     */
    public function partial(?float $paid = null): static
    {
        return $this->state(function (array $attributes) use ($paid): array {
            $original = (float) $attributes['original_amount'];
            $paid ??= round($original / 2, 2);

            return [
                'amount_paid' => $paid,
                'balance' => round($original - $paid, 2),
                'status' => DebtStatus::Partial,
            ];
        });
    }

    /**
     * A debt that has been settled in full.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount_paid' => $attributes['original_amount'],
            'balance' => 0,
            'status' => DebtStatus::Paid,
        ]);
    }

    /**
     * A debt whose due date has already passed.
     */
    public function overdue(int $days = 45): static
    {
        return $this->state(fn (): array => [
            'due_date' => now()->subDays($days)->toDateString(),
        ]);
    }
}
