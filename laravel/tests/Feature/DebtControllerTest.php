<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\User;
use Database\Factories\DebtFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebtControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access and rendering
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('debts.index'))->assertRedirect(route('login'));
        $this->get(route('debts.aging'))->assertRedirect(route('login'));
    }

    public function test_every_debt_screen_renders_for_staff(): void
    {
        $debt = $this->debtFor(Customer::factory()->create(['name' => 'Grace Njeri']));
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('debts.index'))->assertOk()->assertSee('Grace Njeri');
        $this->actingAs($staff)->get(route('debts.show', $debt))->assertOk()->assertSee('Grace Njeri');
        $this->actingAs($staff)->get(route('debts.aging'))->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | The debts list
    |--------------------------------------------------------------------------
    */

    public function test_the_list_leaves_out_settled_debts_by_default(): void
    {
        $customer = Customer::factory()->create();
        $this->debtFor($customer, ['balance' => 500]);
        $this->debtFactory($customer)->paid()->create();

        $this->actingAs($this->staff())
            ->get(route('debts.index'))
            ->assertOk()
            // The "outstanding" filter is the default, so only the unpaid debt
            // should be in the list.
            ->assertViewHas('debts', fn ($debts) => $debts->total() === 1);
    }

    public function test_the_list_can_be_filtered_by_status(): void
    {
        $customer = Customer::factory()->create();
        $this->debtFor($customer);
        $this->debtFactory($customer)->partial()->create();
        $this->debtFactory($customer)->paid()->create();

        $this->actingAs($this->staff())
            ->get(route('debts.index', ['status' => 'paid']))
            ->assertOk()
            ->assertViewHas('debts', fn ($debts) => $debts->total() === 1 && $debts->first()->status === DebtStatus::Paid);
    }

    public function test_the_list_can_be_filtered_to_overdue_debts_only(): void
    {
        $customer = Customer::factory()->create();
        $this->debtFor($customer);
        $this->debtFactory($customer)->overdue()->create();

        $this->actingAs($this->staff())
            ->get(route('debts.index', ['overdue' => '1']))
            ->assertOk()
            ->assertViewHas('debts', fn ($debts) => $debts->total() === 1 && $debts->first()->isOverdue());
    }

    public function test_the_summary_adds_up_what_is_owed_and_overdue(): void
    {
        $customer = Customer::factory()->create();
        $this->debtFor($customer, ['original_amount' => 1000, 'balance' => 1000]);
        $this->debtFactory($customer)->overdue()->create(['original_amount' => 700, 'balance' => 700]);

        $this->actingAs($this->staff())
            ->get(route('debts.index'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['owed'] === 1700.0
                && $summary['overdue'] === 700.0
                && $summary['debtors'] === 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Taking a payment
    |--------------------------------------------------------------------------
    */

    public function test_a_part_payment_reduces_the_debt_and_the_customer_balance(): void
    {
        $customer = Customer::factory()->create(['credit_balance' => 1000]);
        $debt = $this->debtFor($customer, ['original_amount' => 1000, 'balance' => 1000]);
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post(route('debts.payments.store', $debt), [
                'amount' => 400,
                'payment_method' => 'cash',
                'notes' => 'Deposit',
            ])
            ->assertRedirect(route('debts.show', $debt));

        $this->assertSame('400.00', $debt->fresh()->amount_paid);
        $this->assertSame('600.00', $debt->fresh()->balance);
        $this->assertSame(DebtStatus::Partial, $debt->fresh()->status);

        $this->assertSame('600.00', $customer->fresh()->credit_balance);

        $this->assertDatabaseHas('debt_payments', [
            'debt_id' => $debt->id,
            'amount' => 400,
            'payment_method' => PaymentMethod::Cash->value,
            'user_id' => $staff->id,
            'notes' => 'Deposit',
        ]);
    }

    public function test_paying_the_full_balance_settles_the_debt(): void
    {
        $customer = Customer::factory()->create(['credit_balance' => 800]);
        $debt = $this->debtFor($customer, ['original_amount' => 800, 'balance' => 800]);

        $this->actingAs($this->staff())
            ->post(route('debts.payments.store', $debt), [
                'amount' => 800,
                'payment_method' => 'mpesa',
            ])
            ->assertRedirect(route('debts.show', $debt));

        $debt->refresh();

        $this->assertSame(DebtStatus::Paid, $debt->status);
        $this->assertSame('0.00', $debt->balance);
        $this->assertSame('800.00', $debt->amount_paid);
        $this->assertSame('0.00', $customer->fresh()->credit_balance);
    }

    public function test_a_payment_cannot_be_more_than_the_balance(): void
    {
        $customer = Customer::factory()->create(['credit_balance' => 500]);
        $debt = $this->debtFor($customer, ['original_amount' => 500, 'balance' => 500]);

        $this->actingAs($this->staff())
            ->post(route('debts.payments.store', $debt), [
                'amount' => 900,
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('debt_payments', 0);
        $this->assertSame('500.00', $debt->fresh()->balance);
    }

    public function test_a_settled_debt_cannot_take_another_payment(): void
    {
        $customer = Customer::factory()->create();
        $debt = $this->debtFactory($customer)->paid()->create();

        $this->actingAs($this->staff())
            ->post(route('debts.payments.store', $debt), [
                'amount' => 100,
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('debt_payments', 0);
    }

    public function test_a_debt_cannot_be_paid_with_more_credit(): void
    {
        $customer = Customer::factory()->create(['credit_balance' => 500]);
        $debt = $this->debtFor($customer, ['original_amount' => 500, 'balance' => 500]);

        $this->actingAs($this->staff())
            ->post(route('debts.payments.store', $debt), [
                'amount' => 100,
                'payment_method' => 'credit',
            ])
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('debt_payments', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | The aging report
    |--------------------------------------------------------------------------
    */

    public function test_a_debt_is_bucketed_by_its_age(): void
    {
        $customer = Customer::factory()->create(['name' => 'Aged Debtor']);

        // Raised 45 days ago, so it belongs in the 31-60 day column.
        $debt = $this->debtFor($customer, ['original_amount' => 1500, 'balance' => 1500]);
        $debt->forceFill(['created_at' => now()->subDays(45)])->save();

        $this->actingAs($this->staff())
            ->get(route('debts.aging'))
            ->assertOk()
            ->assertSee('Aged Debtor')
            ->assertSee('KSh 1,500.00')
            ->assertViewHas('rows', fn ($rows): bool => (float) $rows->first()['days_31_60'] === 1500.0)
            ->assertViewHas('grand', fn ($grand): bool => $grand === 1500.0);
    }

    public function test_the_aging_report_exports_as_csv(): void
    {
        $customer = Customer::factory()->create(['name' => 'Aged Debtor']);
        $this->debtFor($customer, ['original_amount' => 2500, 'balance' => 2500]);

        $response = $this->actingAs($this->staff())->get(route('debts.aging.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Customer', $csv);
        $this->assertStringContainsString('Aged Debtor', $csv);
        $this->assertStringContainsString('2500.00', $csv);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    /**
     * A debt belonging to the given customer, unpaid by default.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function debtFor(Customer $customer, array $attributes = []): Debt
    {
        return Debt::factory()->for($customer)->create($attributes);
    }

    /**
     * A debt factory for the customer, so a state such as paid() or overdue()
     * can be chained on before the debt is created.
     */
    private function debtFactory(Customer $customer): DebtFactory
    {
        return Debt::factory()->for($customer);
    }
}
