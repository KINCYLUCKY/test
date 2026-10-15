<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_scope_includes_unpaid_and_partly_paid_debts(): void
    {
        $unpaid = $this->createDebt(['status' => DebtStatus::Unpaid]);
        $partial = $this->createDebt([
            'status' => DebtStatus::Partial,
            'amount_paid' => 400,
            'balance' => 600,
        ]);
        $this->createDebt([
            'status' => DebtStatus::Paid,
            'amount_paid' => 1000,
            'balance' => 0,
        ]);

        $results = Debt::query()->unpaid()->pluck('id');

        $this->assertCount(2, $results);
        $this->assertTrue($results->contains($unpaid->id));
        $this->assertTrue($results->contains($partial->id));
    }

    public function test_it_casts_status_and_money_columns(): void
    {
        $debt = $this->createDebt();

        $this->assertSame(DebtStatus::Unpaid, $debt->status);
        $this->assertSame('1000.00', $debt->original_amount);
        $this->assertSame('0.00', $debt->amount_paid);
    }

    public function test_it_belongs_to_a_customer_and_a_sale(): void
    {
        $customer = Customer::factory()->create();
        $sale = Sale::factory()->credit()->create();

        $debt = $this->createDebt([
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
        ]);

        $this->assertTrue($debt->customer->is($customer));
        $this->assertTrue($debt->sale->is($sale));
        $this->assertTrue($customer->debts->contains($debt));
        $this->assertTrue($sale->debt->is($debt));
    }

    public function test_deleting_a_debt_deletes_its_payments(): void
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create();
        $debt = $this->createDebt(['customer_id' => $customer->id]);

        DebtPayment::create([
            'debt_id' => $debt->id,
            'amount' => 500,
            'payment_method' => PaymentMethod::Mpesa,
            'user_id' => $user->id,
        ]);

        $debt->delete();

        $this->assertDatabaseCount('debt_payments', 0);
    }

    public function test_a_customer_reaches_their_payments_through_their_debts(): void
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create();
        $debt = $this->createDebt(['customer_id' => $customer->id]);

        DebtPayment::create([
            'debt_id' => $debt->id,
            'amount' => 250,
            'payment_method' => PaymentMethod::Cash,
            'user_id' => $user->id,
        ]);

        $this->assertCount(1, $customer->debtPayments);
        $this->assertSame('250.00', $customer->debtPayments->first()->amount);
    }

    /**
     * Create a debt with sensible defaults so each test only states what it
     * cares about.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createDebt(array $attributes = []): Debt
    {
        return Debt::create(array_merge([
            'customer_id' => Customer::factory()->create()->id,
            'original_amount' => 1000,
            'amount_paid' => 0,
            'balance' => 1000,
            'status' => DebtStatus::Unpaid,
        ], $attributes));
    }
}
