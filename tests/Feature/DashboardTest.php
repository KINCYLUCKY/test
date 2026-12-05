<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_staff_can_view_the_dashboard(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_todays_sales_sums_only_sales_made_today(): void
    {
        Sale::factory()->create(['total' => 1000]);
        Sale::factory()->create(['total' => 500]);
        Sale::factory()->create(['total' => 9999, 'created_at' => now()->subDay()]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk();
        $this->assertSame(1500.0, $response->viewData('todaySales'));
    }

    public function test_cancelled_sales_are_left_out_of_todays_figures(): void
    {
        Sale::factory()->create(['total' => 1000]);
        Sale::factory()->cancelled()->create(['total' => 5000]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->assertSame(1000.0, $response->viewData('todaySales'));
        $this->assertSame(1, $response->viewData('todayTransactions'));
    }

    public function test_todays_profit_is_the_margin_on_everything_sold_today(): void
    {
        $sale = Sale::factory()->create();

        // (500 - 300) x 2 = 400, plus (1200 - 900) x 1 = 300, so 700 overall.
        SaleItem::factory()->for($sale)->create([
            'quantity' => 2,
            'unit_price' => 500,
            'buying_price' => 300,
        ]);
        SaleItem::factory()->for($sale)->create([
            'quantity' => 1,
            'unit_price' => 1200,
            'buying_price' => 900,
        ]);

        // A sale from yesterday must not leak into today's profit.
        $yesterday = Sale::factory()->create(['created_at' => now()->subDay()]);
        SaleItem::factory()->for($yesterday)->create([
            'quantity' => 5,
            'unit_price' => 1000,
            'buying_price' => 100,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->assertSame(700.0, $response->viewData('todayProfit'));
    }

    public function test_it_counts_transactions_and_works_out_the_average_basket(): void
    {
        Sale::factory()->create(['total' => 1000]);
        Sale::factory()->create(['total' => 500]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->assertSame(2, $response->viewData('todayTransactions'));
        $this->assertSame(750.0, $response->viewData('averageBasket'));
    }

    public function test_the_average_basket_is_zero_when_nothing_has_sold(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->assertSame(0.0, $response->viewData('averageBasket'));
    }

    public function test_low_stock_count_only_includes_active_products_at_their_reorder_level(): void
    {
        Product::factory()->create(['stock_quantity' => 2, 'reorder_level' => 5]);
        Product::factory()->create(['stock_quantity' => 6, 'reorder_level' => 5]);
        Product::factory()->inactive()->create(['stock_quantity' => 0, 'reorder_level' => 5]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->assertSame(1, $response->viewData('lowStockCount'));
    }

    public function test_the_sales_trend_covers_seven_days_and_fills_quiet_days_with_zero(): void
    {
        Sale::factory()->create(['total' => 200]);
        Sale::factory()->create(['total' => 300, 'created_at' => now()->subDays(3)]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $trend = $response->viewData('salesTrend');

        $this->assertCount(7, $trend['labels']);
        $this->assertCount(7, $trend['values']);
        $this->assertSame(today()->format('j M'), $trend['labels'][6]);
        $this->assertSame(200.0, $trend['values'][6]);
        $this->assertSame(300.0, $trend['values'][3]);
        $this->assertSame(0.0, $trend['values'][5]);
    }

    public function test_the_profit_trend_covers_thirty_days(): void
    {
        $sale = Sale::factory()->create();
        SaleItem::factory()->for($sale)->create([
            'quantity' => 2,
            'unit_price' => 500,
            'buying_price' => 300,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $trend = $response->viewData('profitTrend');

        $this->assertCount(30, $trend['labels']);
        $this->assertCount(30, $trend['values']);
        $this->assertSame(400.0, $trend['values'][29]);
    }

    public function test_top_products_are_ranked_by_units_sold_this_month(): void
    {
        $sale = Sale::factory()->create();

        SaleItem::factory()->for($sale)->create([
            'product_name' => 'TP-Link Router',
            'quantity' => 3,
            'unit_price' => 1000,
            'buying_price' => 700,
            'subtotal' => 3000,
        ]);
        SaleItem::factory()->for($sale)->create([
            'product_name' => 'USB Mouse',
            'quantity' => 10,
            'unit_price' => 200,
            'buying_price' => 120,
            'subtotal' => 2000,
        ]);

        // Last month's best seller must not appear.
        $lastMonth = Sale::factory()->create(['created_at' => now()->subMonth()]);
        SaleItem::factory()->for($lastMonth)->create([
            'product_name' => 'Old Laptop',
            'quantity' => 99,
            'subtotal' => 99000,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $top = $response->viewData('topProducts');

        $this->assertCount(2, $top);
        $this->assertSame('USB Mouse', $top[0]['name']);
        $this->assertSame(10, $top[0]['quantity_sold']);
        $this->assertSame('TP-Link Router', $top[1]['name']);
        $this->assertSame(3000.0, $top[1]['revenue']);
    }

    public function test_the_debt_summary_totals_the_balance_and_counts_each_customer_once(): void
    {
        $first = Customer::factory()->create();
        $second = Customer::factory()->create();

        $this->createDebt($first);
        $this->createDebt($first, ['balance' => 300, 'original_amount' => 300]);
        $this->createDebt($second, [
            'balance' => 200,
            'original_amount' => 1000,
            'amount_paid' => 800,
            'status' => DebtStatus::Partial,
        ]);
        // A cleared debt is not outstanding.
        $this->createDebt($second, [
            'balance' => 0,
            'original_amount' => 500,
            'amount_paid' => 500,
            'status' => DebtStatus::Paid,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $summary = $response->viewData('debtSummary');

        $this->assertSame(1000.0, $summary['total_owed']);
        $this->assertSame(2, $summary['debtor_count']);
    }

    public function test_the_low_stock_table_lists_active_products_that_are_running_out(): void
    {
        Product::factory()->lowStock()->create(['name' => 'Cheap Router']);
        Product::factory()->create(['name' => 'Plenty Of Cables', 'stock_quantity' => 50, 'reorder_level' => 5]);
        Product::factory()->inactive()->lowStock()->create(['name' => 'Retired Charger']);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertSee('Cheap Router');
        $response->assertDontSee('Plenty Of Cables');
        $response->assertDontSee('Retired Charger');
    }

    public function test_the_recent_sales_table_shows_the_invoice_customer_and_payment_method(): void
    {
        $customer = Customer::factory()->create(['name' => 'Jane Wanjiru']);

        Sale::factory()->mpesa()->create([
            'invoice_number' => 'INV-2026-0001',
            'customer_id' => $customer->id,
        ]);
        Sale::factory()->create(['invoice_number' => 'INV-2026-0002']);

        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertSee('INV-2026-0001');
        $response->assertSee('Jane Wanjiru');
        $response->assertSee('M-Pesa');
        $response->assertSee('Walk-in');
    }

    public function test_the_expensive_figures_are_cached_for_five_minutes(): void
    {
        Sale::factory()->create(['total' => 1000]);

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();

        $this->assertTrue(Cache::has('dashboard.metrics'));

        // A sale rung up straight afterwards does not change the cached cards
        // until the five minutes are up.
        Sale::factory()->create(['total' => 5000]);

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertViewHas('todaySales', 1000.0);
    }

    public function test_the_dashboard_renders_the_charts_and_a_responsive_grid(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk();
        $response->assertSee('cdn.jsdelivr.net/npm/chart.js', false);
        $response->assertSee('salesTrendChart', false);
        $response->assertSee('profitTrendChart', false);

        // Cards stack on phones, go two-up on tablets and four-up on desktop,
        // exactly as the brief asks.
        $response->assertSee('grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4', false);
        // Tables scroll sideways instead of breaking the layout on a phone.
        $response->assertSee('overflow-x-auto', false);
    }

    /**
     * Create a debt with sensible defaults so the test only states what it
     * cares about.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function createDebt(Customer $customer, array $attributes = []): Debt
    {
        return Debt::create(array_merge([
            'customer_id' => $customer->id,
            'original_amount' => 500,
            'amount_paid' => 0,
            'balance' => 500,
            'status' => DebtStatus::Unpaid,
        ], $attributes));
    }
}
