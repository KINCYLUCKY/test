<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SaleSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\StaffUserSeeder;
use Database\Seeders\SupplierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access and rendering
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.daily-sales'))->assertRedirect(route('login'));
    }

    public function test_the_reports_hub_links_to_every_report(): void
    {
        $this->actingAs($this->staff())
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee(route('reports.daily-sales'), false)
            ->assertSee(route('reports.low-stock'), false)
            ->assertSee(route('reports.profit'), false)
            ->assertSee(route('reports.purchases'), false)
            ->assertSee(route('reports.cashiers'), false)
            ->assertSee(route('debts.aging'), false);
    }

    public function test_every_report_screen_renders_for_staff(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('reports.daily-sales'))->assertOk();
        $this->actingAs($staff)->get(route('reports.low-stock'))->assertOk();
        $this->actingAs($staff)->get(route('reports.profit'))->assertOk();
        $this->actingAs($staff)->get(route('reports.purchases'))->assertOk();
        $this->actingAs($staff)->get(route('reports.cashiers'))->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | Daily sales
    |--------------------------------------------------------------------------
    */

    public function test_the_daily_sales_report_adds_up_todays_takings(): void
    {
        Sale::factory()->create(['total' => 1000, 'vat_amount' => 160]);
        Sale::factory()->create(['total' => 2000, 'vat_amount' => 320]);

        $this->actingAs($this->staff())
            ->get(route('reports.daily-sales'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['gross'] === 3000.0
                && $summary['transactions'] === 2
                && $summary['average'] === 1500.0);
    }

    public function test_the_daily_sales_report_defaults_to_today(): void
    {
        $this->actingAs($this->staff())
            ->get(route('reports.daily-sales'))
            ->assertOk()
            ->assertViewHas('range', fn (array $range): bool => $range['from'] === today()->toDateString()
                && $range['to'] === today()->toDateString());
    }

    public function test_the_daily_sales_report_honours_a_wider_range(): void
    {
        Sale::factory()->create(['created_at' => today()->subDays(2)]);

        $this->actingAs($this->staff())
            ->get(route('reports.daily-sales', ['from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString()]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['transactions'] === 1)
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 7);
    }

    public function test_the_daily_sales_report_leaves_out_cancelled_sales(): void
    {
        Sale::factory()->create(['total' => 1000]);
        Sale::factory()->cancelled()->create(['total' => 9999]);

        $this->actingAs($this->staff())
            ->get(route('reports.daily-sales'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['gross'] === 1000.0 && $summary['transactions'] === 1);
    }

    public function test_the_daily_sales_report_splits_takings_by_payment_method(): void
    {
        Sale::factory()->create(['total' => 1000, 'payment_method' => PaymentMethod::Cash]);
        Sale::factory()->mpesa()->create(['total' => 2500]);

        $this->actingAs($this->staff())
            ->get(route('reports.daily-sales'))
            ->assertOk()
            ->assertViewHas('payments', function (array $payments): bool {
                $byMethod = collect($payments)->keyBy('method');

                return $byMethod['cash']['total'] === 1000.0
                    && $byMethod['mpesa']['total'] === 2500.0
                    && $byMethod['credit']['total'] === 0.0;
            });
    }

    public function test_the_daily_sales_report_can_be_exported_as_csv(): void
    {
        Sale::factory()->create(['total' => 1500]);

        $response = $this->actingAs($this->staff())->get(route('reports.daily-sales.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('Gross sales', $response->streamedContent());
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory and low stock
    |--------------------------------------------------------------------------
    */

    public function test_the_inventory_report_counts_low_and_out_of_stock_products(): void
    {
        Product::factory()->create(['stock_quantity' => 50, 'reorder_level' => 5]);
        Product::factory()->lowStock()->create();
        Product::factory()->create(['stock_quantity' => 0, 'reorder_level' => 5]);

        $this->actingAs($this->staff())
            ->get(route('reports.low-stock'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['products'] === 3
                && $summary['low'] === 1
                && $summary['out'] === 1);
    }

    public function test_the_inventory_report_can_be_filtered_to_low_stock(): void
    {
        Product::factory()->lowStock()->create();
        Product::factory()->create(['stock_quantity' => 50, 'reorder_level' => 5]);

        $this->actingAs($this->staff())
            ->get(route('reports.low-stock', ['status' => 'low']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['products'] === 1 && $summary['low'] === 1);
    }

    public function test_the_inventory_report_values_stock_at_cost_and_at_price(): void
    {
        Product::factory()->create([
            'stock_quantity' => 4,
            'reorder_level' => 5,
            'buying_price' => 1000,
            'selling_price' => 1500,
        ]);

        $this->actingAs($this->staff())
            ->get(route('reports.low-stock'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['buying_value'] === 4000.0
                && $summary['selling_value'] === 6000.0);
    }

    /*
    |--------------------------------------------------------------------------
    | Profit and margin
    |--------------------------------------------------------------------------
    */

    public function test_the_profit_report_ranks_products_by_profit(): void
    {
        $big = Product::factory()->create();
        $small = Product::factory()->create();

        $sale = Sale::factory()->create();

        SaleItem::factory()->for($sale)->for($big)->create([
            'product_name' => 'Big Earner',
            'quantity' => 2,
            'unit_price' => 1000,
            'buying_price' => 600,
            'subtotal' => 2000,
        ]);

        SaleItem::factory()->for($sale)->for($small)->create([
            'product_name' => 'Small Earner',
            'quantity' => 1,
            'unit_price' => 500,
            'buying_price' => 400,
            'subtotal' => 500,
        ]);

        $this->actingAs($this->staff())
            ->get(route('reports.profit'))
            ->assertOk()
            ->assertViewHas('rows', function (array $rows): bool {
                return $rows[0]['name'] === 'Big Earner'
                    && $rows[0]['profit'] === 800.0
                    && abs($rows[0]['margin'] - 66.67) < 0.01
                    && $rows[1]['name'] === 'Small Earner';
            })
            ->assertViewHas('summary', fn (array $summary): bool => $summary['revenue'] === 2500.0
                && $summary['cost'] === 1600.0
                && $summary['profit'] === 900.0);
    }

    public function test_the_profit_report_can_be_sorted_the_other_way(): void
    {
        $first = Product::factory()->create();
        $second = Product::factory()->create();
        $sale = Sale::factory()->create();

        SaleItem::factory()->for($sale)->for($first)->create([
            'product_name' => 'Big Earner',
            'quantity' => 2,
            'unit_price' => 1000,
            'buying_price' => 600,
            'subtotal' => 2000,
        ]);

        SaleItem::factory()->for($sale)->for($second)->create([
            'product_name' => 'Small Earner',
            'quantity' => 1,
            'unit_price' => 500,
            'buying_price' => 400,
            'subtotal' => 500,
        ]);

        $this->actingAs($this->staff())
            ->get(route('reports.profit', ['sort' => 'profit', 'direction' => 'asc']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => $rows[0]['name'] === 'Small Earner'
                && $rows[1]['name'] === 'Big Earner');
    }

    public function test_the_profit_report_leaves_out_cancelled_sales(): void
    {
        $product = Product::factory()->create();
        $sale = Sale::factory()->cancelled()->create();

        SaleItem::factory()->for($sale)->for($product)->create([
            'product_name' => 'Cancelled Line',
            'quantity' => 1,
            'unit_price' => 1000,
            'buying_price' => 600,
            'subtotal' => 1000,
        ]);

        $this->actingAs($this->staff())
            ->get(route('reports.profit'))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => count($rows) === 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Purchases by supplier
    |--------------------------------------------------------------------------
    */

    public function test_the_purchases_report_groups_stock_in_by_supplier(): void
    {
        $sahara = Supplier::factory()->create(['name' => 'Sahara Technologies']);
        $netgear = Supplier::factory()->create(['name' => 'NetGear Kenya']);

        $saharaProduct = Product::factory()->for($sahara)->create(['buying_price' => 1000]);
        $netgearProduct = Product::factory()->for($netgear)->create(['buying_price' => 500]);

        StockMovement::factory()->for($saharaProduct)->create([
            'type' => StockMovementType::In,
            'quantity' => 3,
        ]);

        StockMovement::factory()->for($netgearProduct)->create([
            'type' => StockMovementType::In,
            'quantity' => 2,
        ]);

        $this->actingAs($this->staff())
            ->get(route('reports.purchases'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 4000.0
                && $summary['suppliers'] === 2
                && $summary['units'] === 5
                && $summary['top'] === 'Sahara Technologies')
            ->assertViewHas('rows', fn (array $rows): bool => $rows[0]['name'] === 'Sahara Technologies'
                && $rows[0]['value'] === 3000.0);
    }

    public function test_the_purchases_report_ignores_stock_that_left_the_shop(): void
    {
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->for($supplier)->create(['buying_price' => 1000]);

        StockMovement::factory()->for($product)->create([
            'type' => StockMovementType::Out,
            'quantity' => 5,
        ]);

        $this->actingAs($this->staff())
            ->get(route('reports.purchases'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 0.0);
    }

    public function test_the_purchases_report_can_be_exported_as_csv(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Sahara Technologies']);
        $product = Product::factory()->for($supplier)->create(['buying_price' => 1000]);

        StockMovement::factory()->for($product)->create([
            'type' => StockMovementType::In,
            'quantity' => 3,
        ]);

        $response = $this->actingAs($this->staff())->get(route('reports.purchases.export'));

        $response->assertOk();
        $this->assertStringContainsString('Sahara Technologies', $response->streamedContent());
    }

    /*
    |--------------------------------------------------------------------------
    | Sales by cashier
    |--------------------------------------------------------------------------
    */

    public function test_the_cashier_report_groups_sales_by_the_person_who_served_them(): void
    {
        $mary = User::factory()->staff()->create(['name' => 'Mary Wambui']);
        $john = User::factory()->staff()->create(['name' => 'John Otieno']);

        Sale::factory()->for($mary, 'user')->create(['total' => 1000]);
        Sale::factory()->for($mary, 'user')->create(['total' => 3000]);
        Sale::factory()->for($john, 'user')->create(['total' => 2000]);

        $this->actingAs($mary)
            ->get(route('reports.cashiers'))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows): bool => $rows[0]['name'] === 'Mary Wambui'
                && $rows[0]['transactions'] === 2
                && $rows[0]['total'] === 4000.0
                && $rows[0]['average'] === 2000.0)
            ->assertViewHas('summary', fn (array $summary): bool => $summary['cashiers'] === 2
                && $summary['total'] === 6000.0);
    }

    /*
    |--------------------------------------------------------------------------
    | The whole desk against a fully seeded shop
    |--------------------------------------------------------------------------
    */

    public function test_every_report_renders_with_a_fully_seeded_shop(): void
    {
        $this->seedShop();

        $admin = User::query()->where('email', 'admin@balsheet.test')->sole();

        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.daily-sales'))->assertOk()->assertSee('Total sales');
        $this->actingAs($admin)->get(route('reports.low-stock'))->assertOk()->assertSee('Stock value');
        $this->actingAs($admin)->get(route('reports.profit'))->assertOk()->assertSee('Gross profit');
        $this->actingAs($admin)->get(route('reports.purchases'))->assertOk()->assertSee('Total purchases');
        $this->actingAs($admin)->get(route('reports.cashiers'))->assertOk()->assertSee('Cashiers');

        // The exports stream a CSV rather than a page.
        $this->actingAs($admin)->get(route('reports.daily-sales.export'))->assertOk();
        $this->actingAs($admin)->get(route('reports.low-stock.export'))->assertOk();
        $this->actingAs($admin)->get(route('reports.profit.export'))->assertOk();
        $this->actingAs($admin)->get(route('reports.purchases.export'))->assertOk();
        $this->actingAs($admin)->get(route('reports.cashiers.export'))->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Seed the whole demo shop, in the order DatabaseSeeder uses.
     */
    private function seedShop(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(StaffUserSeeder::class);
        $this->seed(CategorySeeder::class);
        $this->seed(SettingSeeder::class);
        $this->seed(SupplierSeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(CustomerSeeder::class);
        $this->seed(SaleSeeder::class);
    }

    /**
     * A signed-in member of staff.
     */
    private function staff(): User
    {
        return User::factory()->staff()->create();
    }
}
