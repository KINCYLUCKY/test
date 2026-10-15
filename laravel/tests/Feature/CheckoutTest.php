<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Valid checkout payload.
     *
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Wanjiku',
            'email' => 'jane@example.com',
            'phone' => '+254 712 345 678',
            'address' => '12 Kimathi Street, Block C',
            'city' => 'Nairobi',
            'notes' => 'Call before delivery',
        ], $overrides);
    }

    public function test_checkout_redirects_to_the_cart_when_empty(): void
    {
        $this->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_checkout_page_shows_the_order_summary(): void
    {
        $product = Product::factory()->create(['name' => 'TechBook Air 13', 'price' => 72000, 'stock' => 3]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('TechBook Air 13')
            ->assertSee(format_price(72000));
    }

    public function test_checkout_requires_valid_delivery_details(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);

        $this->post(route('checkout.store'), [
            'name' => 'J',
            'email' => 'not-an-email',
            'phone' => 'abc',
            'address' => 'x',
            'city' => '',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'address', 'city']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_is_created_and_stock_is_reduced(): void
    {
        $product = Product::factory()->create(['price' => 1500, 'stock' => 5]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 2]);

        $response = $this->post(route('checkout.store'), $this->payload());

        $order = Order::query()->sole();

        $response->assertRedirect(route('checkout.success', $order));

        $this->assertSame('Jane Wanjiku', $order->customer_name);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('3000.00', $order->total_amount);
        $this->assertSame('ORD-'.now()->year.'-'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT), $order->order_number);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => '1500.00',
            'subtotal' => '3000.00',
        ]);

        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_cart_is_emptied_after_a_successful_order(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);

        $this->post(route('checkout.store'), $this->payload());

        $this->assertSame([], session(Cart::SESSION_KEY, []));
    }

    public function test_success_page_is_only_shown_for_the_order_just_placed(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $this->post(route('cart.store'), ['product_id' => $product->id, 'qty' => 1]);
        $this->post(route('checkout.store'), $this->payload());

        $order = Order::query()->sole();

        $this->get(route('checkout.success', $order))->assertOk()->assertSee($order->order_number);
        $this->get(route('checkout.success', $order))->assertRedirect(route('home'));
    }
}
