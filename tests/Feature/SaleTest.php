<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_today_scope_returns_only_sales_made_today(): void
    {
        $today = Sale::factory()->create();
        Sale::factory()->create(['created_at' => now()->subDay()]);

        $results = Sale::query()->today()->get();

        $this->assertCount(1, $results);
        $this->assertTrue($results->first()->is($today));
    }

    public function test_it_casts_payment_method_and_status_to_enums(): void
    {
        $sale = Sale::factory()->mpesa()->create();

        $this->assertSame(PaymentMethod::Mpesa, $sale->payment_method);
        $this->assertSame(SaleStatus::Completed, $sale->status);
    }

    public function test_the_credit_state_leaves_nothing_paid(): void
    {
        $sale = Sale::factory()->credit()->create();

        $this->assertSame(PaymentMethod::Credit, $sale->payment_method);
        $this->assertSame('0.00', $sale->amount_paid);
    }

    public function test_the_cancelled_state_sets_the_cancelled_status(): void
    {
        $sale = Sale::factory()->cancelled()->create();

        $this->assertSame(SaleStatus::Cancelled, $sale->status);
    }

    public function test_deleting_a_sale_deletes_its_items(): void
    {
        $sale = Sale::factory()->create();
        SaleItem::factory()->count(2)->for($sale)->create();

        $sale->delete();

        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_it_belongs_to_a_customer_and_a_user(): void
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create();

        $sale = Sale::factory()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
        ]);

        $this->assertTrue($sale->customer->is($customer));
        $this->assertTrue($sale->user->is($user));
        $this->assertTrue($customer->sales->contains($sale));
    }

    public function test_a_walk_in_sale_has_no_customer(): void
    {
        $sale = Sale::factory()->create();

        $this->assertNull($sale->customer);
    }

    public function test_a_sale_line_snapshots_the_product_details(): void
    {
        $sale = Sale::factory()->create();
        $item = SaleItem::factory()->for($sale)->create([
            'product_name' => 'TP-Link Router',
            'quantity' => 2,
            'unit_price' => 4500,
            'buying_price' => 3000,
            'subtotal' => 9000,
        ]);

        $this->assertSame('TP-Link Router', $item->product_name);
        $this->assertSame('9000.00', $item->subtotal);
        $this->assertTrue($item->sale->is($sale));
        $this->assertCount(1, $sale->saleItems);
    }
}
