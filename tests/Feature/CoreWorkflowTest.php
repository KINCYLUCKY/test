<?php

namespace Tests\Feature;

use App\Enums\DebtStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The six things a shopkeeper does most often, end to end.
 *
 * Each test walks a real request through the controllers, requests and
 * services, so it proves the whole chain - not just one class - still works.
 */
class CoreWorkflowTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_product(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('products.store'), [
            'sku' => '',
            'name' => 'Wireless Mouse',
            'description' => 'A simple USB mouse.',
            'category_id' => null,
            'supplier_id' => null,
            'buying_price' => 600,
            'selling_price' => 900,
            'stock_quantity' => 12,
            'reorder_level' => 4,
            'barcode' => '',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $product = Product::query()->where('name', 'Wireless Mouse')->firstOrFail();

        $this->assertSame('600.00', $product->buying_price);
        $this->assertSame('900.00', $product->selling_price);
        $this->assertSame(12, $product->stock_quantity);
        // A blank SKU is filled in for the shopkeeper.
        $this->assertSame('PRD-0001', $product->sku);

        // The opening stock is written to the ledger like any other movement.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::In->value,
            'quantity' => 12,
            'user_id' => $admin->id,
        ]);
    }

    public function test_staff_cannot_delete_product(): void
    {
        $staff = User::factory()->staff()->create();
        $product = Product::factory()->create(['name' => 'Guarded Item']);

        $this->actingAs($staff)
            ->delete(route('products.destroy', $product))
            ->assertForbidden();

        // Untouched: neither gone nor sent to the bin.
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'deleted_at' => null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Stock
    |--------------------------------------------------------------------------
    */

    public function test_stock_out_reduces_quantity(): void
    {
        $staff = User::factory()->staff()->create();
        $product = Product::factory()->create(['stock_quantity' => 20]);

        $this->actingAs($staff)
            ->post(route('stock.store'), [
                'type' => 'out',
                'product_id' => $product->id,
                'mode' => 'delta',
                'quantity' => 5,
                'reason' => 'Damaged in the store',
                'reference' => null,
            ])
            ->assertRedirect();

        $this->assertSame(15, $product->fresh()->stock_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Out->value,
            'quantity' => 5,
            'user_id' => $staff->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Credit sales and debts
    |--------------------------------------------------------------------------
    */

    public function test_credit_sale_creates_debt(): void
    {
        $staff = User::factory()->staff()->create();
        $product = Product::factory()->create(['selling_price' => 800, 'stock_quantity' => 5]);
        $customer = Customer::factory()->create(['credit_balance' => 0]);

        $this->actingAs($staff)
            ->post(route('sales.store'), [
                'payment_method' => 'credit',
                'apply_vat' => '0',
                'discount_type' => 'none',
                'discount_value' => null,
                'amount_paid' => 0,
                'customer_id' => $customer->id,
                'notes' => null,
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $sale = Sale::query()->firstOrFail();

        $this->assertSame('0.00', $sale->amount_paid);
        // Stock came off the shelf even though no money changed hands.
        $this->assertSame(4, $product->fresh()->stock_quantity);

        $this->assertDatabaseHas('debts', [
            'sale_id' => $sale->id,
            'customer_id' => $customer->id,
            'original_amount' => 800,
            'balance' => 800,
            'status' => DebtStatus::Unpaid->value,
        ]);

        $this->assertSame('800.00', $customer->fresh()->credit_balance);
    }

    public function test_debt_payment_updates_balance(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['credit_balance' => 1000]);
        $debt = Debt::factory()->for($customer)->create([
            'original_amount' => 1000,
            'balance' => 1000,
        ]);

        $this->actingAs($staff)
            ->post(route('debts.payments.store', $debt), [
                'amount' => 400,
                'payment_method' => 'cash',
                'notes' => 'Part payment',
            ])
            ->assertRedirect(route('debts.show', $debt));

        $this->assertSame('400.00', $debt->fresh()->amount_paid);
        $this->assertSame('600.00', $debt->fresh()->balance);
        $this->assertSame(DebtStatus::Partial, $debt->fresh()->status);

        // The customer's running total comes down with it.
        $this->assertSame('600.00', $customer->fresh()->credit_balance);

        $this->assertDatabaseHas('debt_payments', [
            'debt_id' => $debt->id,
            'amount' => 400,
            'user_id' => $staff->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    public function test_low_stock_appears_on_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        Product::factory()->create([
            'name' => 'Running Out Of Sugar',
            'stock_quantity' => 2,
            'reorder_level' => 5,
        ]);

        Product::factory()->create([
            'name' => 'Plenty Of Flour',
            'stock_quantity' => 90,
            'reorder_level' => 5,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Running Out Of Sugar');
        $response->assertViewHas('lowStockCount', 1);
    }
}
