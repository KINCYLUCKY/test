<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access and rendering
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('sales.create'))->assertRedirect(route('login'));
    }

    public function test_the_pos_screen_renders_the_products_for_sale(): void
    {
        Product::factory()->create(['name' => 'Sugar 1kg', 'selling_price' => 150]);
        Product::factory()->inactive()->create(['name' => 'Withdrawn Item']);

        $this->actingAs($this->staff())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Point of sale')
            ->assertSee('Sugar 1kg')
            ->assertDontSee('Withdrawn Item');
    }

    public function test_the_pos_passes_the_vat_settings_to_the_page(): void
    {
        Setting::set('vat_registered', '0');

        // The config is handed to Alpine as JSON, so the quotes come through
        // escaped. Checking the escaped key proves the value reached the page.
        $this->actingAs($this->staff())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('vatRegistered\u0022:false', false);
    }

    public function test_the_receipt_prints_the_business_details_and_the_sale(): void
    {
        Setting::set('business_name', 'Mama Njeri Shop');
        Setting::set('business_phone', '0712 345 678');
        Setting::set('receipt_footer', 'Karibu tena.');

        $sale = $this->sale();
        $sale->saleItems()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Milk 500ml',
            'quantity' => 2,
            'unit_price' => 60,
            'buying_price' => 45,
            'subtotal' => 120,
        ]);

        $this->actingAs($this->staff())
            ->get(route('sales.receipt', $sale))
            ->assertOk()
            ->assertSee('Mama Njeri Shop')
            ->assertSee('0712 345 678')
            ->assertSee($sale->invoice_number)
            ->assertSee('Milk 500ml')
            ->assertSee('Karibu tena.');
    }

    public function test_the_sale_page_shows_its_lines_and_totals(): void
    {
        $sale = $this->sale(['subtotal' => 500, 'vat_amount' => 80, 'total' => 580, 'amount_paid' => 1000, 'change_given' => 420]);

        $sale->saleItems()->create([
            'product_id' => Product::factory()->create()->id,
            'product_name' => 'Bread',
            'quantity' => 2,
            'unit_price' => 250,
            'buying_price' => 180,
            'subtotal' => 500,
        ]);

        $this->actingAs($this->staff())
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Bread')
            ->assertSee('KSh 580.00');
    }

    /*
    |--------------------------------------------------------------------------
    | Taking money
    |--------------------------------------------------------------------------
    */

    public function test_a_cash_sale_is_saved_with_its_items_and_change(): void
    {
        $product = Product::factory()->create(['selling_price' => 200, 'buying_price' => 150, 'stock_quantity' => 10]);
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 3]],
                'amount_paid' => 1000,
            ]))
            ->assertRedirect(route('sales.receipt', Sale::first()));

        $sale = Sale::firstOrFail();

        // 3 x 200 = 600, no VAT applied on this sale.
        $this->assertSame('600.00', $sale->total);
        $this->assertSame('1000.00', $sale->amount_paid);
        $this->assertSame('400.00', $sale->change_given);
        $this->assertSame(PaymentMethod::Cash, $sale->payment_method);
        $this->assertSame(SaleStatus::Completed, $sale->status);

        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 3,
            'unit_price' => 200,
            'buying_price' => 150,
            'subtotal' => 600,
        ]);

        // Stock came off the shelf and the ledger explains it.
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity' => 3,
            'reference' => $sale->invoice_number,
            'user_id' => $staff->id,
        ]);
    }

    public function test_a_sale_uses_the_price_in_the_database_not_the_posted_one(): void
    {
        $product = Product::factory()->create(['selling_price' => 500, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1]],
                'amount_paid' => 500,
            ]))
            ->assertRedirect();

        $this->assertSame('500.00', Sale::firstOrFail()->total);
    }

    public function test_vat_is_added_when_the_switch_is_on(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'apply_vat' => '1',
                'amount_paid' => 1160,
            ]))
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame('1000.00', $sale->subtotal);
        $this->assertSame('160.00', $sale->vat_amount);
        $this->assertSame('1160.00', $sale->total);
    }

    public function test_no_vat_is_added_when_the_switch_is_off(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'amount_paid' => 1000,
            ]))
            ->assertRedirect();

        $this->assertSame('0.00', Sale::firstOrFail()->vat_amount);
    }

    public function test_a_shop_that_is_not_registered_never_charges_vat(): void
    {
        Setting::set('vat_registered', '0');
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'apply_vat' => '1',
                'amount_paid' => 1000,
            ]))
            ->assertRedirect();

        $this->assertSame('0.00', Sale::firstOrFail()->vat_amount);
    }

    public function test_a_fixed_discount_is_taken_off_the_total(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'discount_type' => 'fixed',
                'discount_value' => 250,
                'amount_paid' => 750,
            ]))
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame('250.00', $sale->discount);
        $this->assertSame('750.00', $sale->total);
    }

    public function test_a_percentage_discount_is_worked_out_on_the_subtotal(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'discount_type' => 'percent',
                'discount_value' => 10,
                'amount_paid' => 900,
            ]))
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame('100.00', $sale->discount);
        $this->assertSame('900.00', $sale->total);
    }

    public function test_vat_is_charged_on_the_discounted_subtotal(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'discount_type' => 'fixed',
                'discount_value' => 500,
                'apply_vat' => '1',
                'amount_paid' => 580,
            ]))
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        // 500 taxable at 16% = 80 VAT, so 580 all in.
        $this->assertSame('80.00', $sale->vat_amount);
        $this->assertSame('580.00', $sale->total);
    }

    public function test_an_mpesa_sale_settles_to_the_total(): void
    {
        $product = Product::factory()->create(['selling_price' => 300, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 2]],
                'payment_method' => 'mpesa',
            ]))
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame(PaymentMethod::Mpesa, $sale->payment_method);
        $this->assertSame('600.00', $sale->amount_paid);
        $this->assertSame('0.00', $sale->change_given);
    }

    public function test_a_credit_sale_raises_a_debt_and_lifts_the_customer_balance(): void
    {
        $product = Product::factory()->create(['selling_price' => 800, 'stock_quantity' => 5]);
        $customer = Customer::factory()->create(['credit_balance' => 0]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => 'credit',
                'customer_id' => $customer->id,
            ]))
            ->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->assertSame('0.00', $sale->amount_paid);
        $this->assertSame($customer->id, $sale->customer_id);

        $this->assertDatabaseHas('debts', [
            'sale_id' => $sale->id,
            'customer_id' => $customer->id,
            'original_amount' => 800,
            'amount_paid' => 0,
            'balance' => 800,
            'status' => DebtStatus::Unpaid->value,
        ]);

        $this->assertSame('800.00', $customer->fresh()->credit_balance);
    }

    public function test_a_credit_sale_needs_a_customer(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => 'credit',
                'customer_id' => null,
            ]))
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_a_cash_sale_is_rejected_when_the_cash_is_short(): void
    {
        $product = Product::factory()->create(['selling_price' => 1000, 'stock_quantity' => 5]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'amount_paid' => 900,
            ]))
            ->assertSessionHasErrors('amount_paid');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_a_sale_cannot_be_completed_with_an_empty_cart(): void
    {
        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload(['items' => []]))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_a_sale_cannot_oversell_the_stock_on_hand(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 5]],
                'amount_paid' => 1000000,
            ]))
            ->assertSessionHasErrors('quantity');

        // The whole sale rolled back: no sale, no movements, stock untouched.
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    public function test_two_lines_for_the_same_product_are_merged(): void
    {
        $product = Product::factory()->create(['selling_price' => 100, 'stock_quantity' => 10]);

        $this->actingAs($this->staff())
            ->post(route('sales.store'), $this->payload([
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                    ['product_id' => $product->id, 'quantity' => 3],
                ],
                'amount_paid' => 500,
            ]))
            ->assertRedirect();

        $this->assertDatabaseCount('sale_items', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('500.00', Sale::firstOrFail()->total);
    }

    public function test_invoice_numbers_run_one_up_each_sale(): void
    {
        $product = Product::factory()->create(['selling_price' => 100, 'stock_quantity' => 10]);
        $staff = $this->staff();

        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($staff)->post(route('sales.store'), $this->payload([
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'amount_paid' => 100,
            ]));
        }

        $prefix = 'INV-'.now()->format('Ymd').'-';

        $this->assertSame($prefix.'0001', Sale::orderBy('id')->first()->invoice_number);
        $this->assertSame($prefix.'0002', Sale::orderByDesc('id')->first()->invoice_number);
    }

    /*
    |--------------------------------------------------------------------------
    | The history
    |--------------------------------------------------------------------------
    */

    public function test_the_history_lists_sales(): void
    {
        $sale = $this->sale(['invoice_number' => 'INV-TEST-0007']);

        $this->actingAs($this->staff())
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('INV-TEST-0007');
    }

    public function test_the_history_can_be_filtered_by_payment_method(): void
    {
        $cash = $this->sale(['invoice_number' => 'INV-CASH']);
        $credit = $this->sale(['invoice_number' => 'INV-CREDIT', 'payment_method' => PaymentMethod::Credit]);

        $this->actingAs($this->staff())
            ->get(route('sales.index', ['payment' => 'credit']))
            ->assertOk()
            ->assertSee($credit->invoice_number)
            ->assertDontSee($cash->invoice_number);
    }

    public function test_the_history_can_be_filtered_by_cashier(): void
    {
        $alice = $this->staff();
        $bob = $this->staff();

        $mine = $this->sale(['invoice_number' => 'INV-ALICE', 'user_id' => $alice->id]);
        $theirs = $this->sale(['invoice_number' => 'INV-BOB', 'user_id' => $bob->id]);

        $this->actingAs($alice)
            ->get(route('sales.index', ['cashier' => $alice->id]))
            ->assertOk()
            ->assertSee($mine->invoice_number)
            ->assertDontSee($theirs->invoice_number);
    }

    public function test_the_history_can_be_filtered_within_a_date_range(): void
    {
        $today = $this->sale(['invoice_number' => 'INV-TODAY']);

        $old = $this->sale(['invoice_number' => 'INV-OLD']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($this->staff())
            ->get(route('sales.index', ['from' => now()->toDateString()]))
            ->assertOk()
            ->assertSee($today->invoice_number)
            ->assertDontSee($old->invoice_number);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancelling
    |--------------------------------------------------------------------------
    */

    public function test_an_admin_can_cancel_a_sale_and_the_stock_comes_back(): void
    {
        $product = Product::factory()->create(['selling_price' => 100, 'stock_quantity' => 10]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sales.store'), $this->payload([
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
            'amount_paid' => 400,
        ]));

        $sale = Sale::firstOrFail();
        $this->assertSame(6, $product->fresh()->stock_quantity);

        $this->actingAs($admin)
            ->post(route('sales.cancel', $sale))
            ->assertRedirect();

        $this->assertSame(SaleStatus::Cancelled, $sale->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Return->value,
            'quantity' => 4,
            'reference' => $sale->invoice_number,
        ]);
    }

    public function test_a_member_of_staff_cannot_cancel_a_sale(): void
    {
        $sale = $this->sale();
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post(route('sales.cancel', $sale))
            ->assertForbidden();

        $this->assertSame(SaleStatus::Completed, $sale->fresh()->status);
    }

    public function test_cancelling_a_credit_sale_reverses_the_debt_and_the_customer_balance(): void
    {
        $product = Product::factory()->create(['selling_price' => 800, 'stock_quantity' => 5]);
        $customer = Customer::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sales.store'), $this->payload([
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'credit',
            'customer_id' => $customer->id,
        ]));

        $sale = Sale::firstOrFail();
        $this->assertSame('800.00', $customer->fresh()->credit_balance);

        $this->actingAs($admin)->post(route('sales.cancel', $sale))->assertRedirect();

        $this->assertDatabaseCount('debts', 0);
        $this->assertSame('0.00', $customer->fresh()->credit_balance);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_a_credit_sale_with_a_payment_against_it_cannot_be_cancelled(): void
    {
        $product = Product::factory()->create(['selling_price' => 800, 'stock_quantity' => 5]);
        $customer = Customer::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('sales.store'), $this->payload([
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'credit',
            'customer_id' => $customer->id,
        ]));

        $sale = Sale::firstOrFail();
        $debt = Debt::firstOrFail();

        $debt->debtPayments()->create([
            'amount' => 200,
            'payment_method' => PaymentMethod::Cash,
            'user_id' => $admin->id,
        ]);
        $debt->update(['amount_paid' => 200, 'balance' => 600, 'status' => DebtStatus::Partial]);

        $this->actingAs($admin)
            ->post(route('sales.cancel', $sale))
            ->assertSessionHas('error');

        $this->assertSame(SaleStatus::Completed, $sale->fresh()->status);
        $this->assertDatabaseCount('debts', 1);
        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    public function test_a_cancelled_sale_is_left_out_of_the_takings(): void
    {
        $this->sale(['total' => 500, 'subtotal' => 500, 'amount_paid' => 500, 'status' => SaleStatus::Cancelled]);

        // The history still lists the sale (and shows it as cancelled) …
        $this->actingAs($this->staff())
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee('Cancelled');

        // … but the takings only ever add up sales that still count.
        $this->assertSame(0.0, (float) Sale::notCancelled()->sum('total'));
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

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sale(array $attributes = []): Sale
    {
        return Sale::factory()->create($attributes);
    }

    /**
     * Everything the till posts, with sensible defaults for a cash sale.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'payment_method' => 'cash',
            'apply_vat' => '0',
            'discount_type' => 'none',
            'discount_value' => null,
            'amount_paid' => 0,
            'customer_id' => null,
            'notes' => null,
            'items' => [],
        ], $overrides);
    }
}
