<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_casts_money_columns_and_the_active_flag(): void
    {
        $product = Product::factory()->create([
            'buying_price' => 1000,
            'selling_price' => 1500,
            'is_active' => 1,
        ]);

        $this->assertSame('1000.00', $product->buying_price);
        $this->assertSame('1500.00', $product->selling_price);
        $this->assertTrue($product->is_active);
    }

    public function test_margin_is_the_selling_price_minus_the_buying_price(): void
    {
        $product = Product::factory()->create([
            'buying_price' => 800,
            'selling_price' => 1200,
        ]);

        $this->assertSame(400.0, $product->margin);
    }

    public function test_margin_percentage_is_profit_over_the_buying_price(): void
    {
        $product = Product::factory()->create([
            'buying_price' => 800,
            'selling_price' => 1200,
        ]);

        $this->assertSame(50.0, $product->margin_percentage);
    }

    public function test_margin_percentage_is_zero_when_the_buying_price_is_zero(): void
    {
        $product = Product::factory()->create([
            'buying_price' => 0,
            'selling_price' => 1200,
        ]);

        $this->assertSame(0.0, $product->margin_percentage);
    }

    public function test_is_low_stock_is_true_when_stock_reaches_the_reorder_level(): void
    {
        $product = Product::factory()->create([
            'stock_quantity' => 5,
            'reorder_level' => 5,
        ]);

        $this->assertTrue($product->is_low_stock);
    }

    public function test_is_low_stock_is_false_when_stock_is_above_the_reorder_level(): void
    {
        $product = Product::factory()->create([
            'stock_quantity' => 6,
            'reorder_level' => 5,
        ]);

        $this->assertFalse($product->is_low_stock);
    }

    public function test_low_stock_scope_returns_only_products_at_or_below_their_level(): void
    {
        $low = Product::factory()->lowStock()->create();
        Product::factory()->create(['stock_quantity' => 50, 'reorder_level' => 5]);

        $results = Product::query()->lowStock()->get();

        $this->assertCount(1, $results);
        $this->assertTrue($results->first()->is($low));
    }

    public function test_it_soft_deletes_and_can_be_restored(): void
    {
        $product = Product::factory()->create();

        $product->delete();

        $this->assertSoftDeleted($product);
        $this->assertSame(1, Product::withTrashed()->count());

        $product->restore();

        $this->assertSame(1, Product::query()->count());
    }

    public function test_deleting_a_category_nulls_the_products_category(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $category->delete();

        $this->assertNull($product->fresh()->category_id);
    }

    public function test_it_belongs_to_a_category_and_a_supplier(): void
    {
        $category = Category::factory()->create();
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
        ]);

        $this->assertTrue($product->category->is($category));
        $this->assertTrue($product->supplier->is($supplier));
        $this->assertTrue($category->products->contains($product));
        $this->assertTrue($supplier->products->contains($product));
    }

    public function test_it_has_many_stock_movements_and_sale_items(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();

        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovementType::In,
            'quantity' => 10,
            'user_id' => $user->id,
        ]);
        SaleItem::factory()->for($product)->create();

        $this->assertCount(1, $product->stockMovements);
        $this->assertCount(1, $product->saleItems);
        $this->assertSame(StockMovementType::In, $product->stockMovements->first()->type);
    }
}
