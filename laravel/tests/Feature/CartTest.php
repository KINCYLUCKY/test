<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_added_to_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->from(route('products.show', $product))
            ->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 2])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('toast');

        $this->assertSame([$product->id => 2], session(Cart::SESSION_KEY));
    }

    public function test_adding_more_than_the_available_stock_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 1]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 5])
            ->assertSessionHas('toast');

        $this->assertNull(session(Cart::SESSION_KEY));
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1])
            ->assertSessionHas('toast');

        $this->assertNull(session(Cart::SESSION_KEY));
    }

    public function test_cart_page_lists_items_with_totals(): void
    {
        $product = Product::factory()->create(['name' => 'Wireless Mouse', 'price' => 1500, 'stock' => 4]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 2]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Wireless Mouse')
            ->assertSee(format_price(3000));
    }

    public function test_cart_quantity_can_be_updated(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);

        $this->patch(route('cart.update', $product), ['qty' => 3])
            ->assertRedirect(route('cart.index'));

        $this->assertSame([$product->id => 3], session(Cart::SESSION_KEY));
    }

    public function test_setting_quantity_to_zero_removes_the_line(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);

        $this->patch(route('cart.update', $product), ['qty' => 0])
            ->assertRedirect(route('cart.index'));

        $this->assertSame([], session(Cart::SESSION_KEY, []));
    }

    public function test_item_can_be_removed_from_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);

        $this->delete(route('cart.destroy', $product))
            ->assertRedirect(route('cart.index'));

        $this->assertSame([], session(Cart::SESSION_KEY, []));
    }

    public function test_adding_an_unknown_product_fails_validation(): void
    {
        $this->post(route('cart.store'), ['product_id' => 9999, 'qty' => 1])
            ->assertSessionHasErrors('product_id');
    }
}
