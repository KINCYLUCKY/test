<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopBrowsingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_the_home_page(): void
    {
        Category::factory()->create(['name' => 'Laptops']);
        Product::factory()->create(['name' => 'TechBook Pro 14', 'stock' => 5]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('TechBook Pro 14');
    }

    public function test_product_listing_shows_products(): void
    {
        Product::factory()->create(['name' => 'SmartPhone X']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('SmartPhone X');
    }

    public function test_product_listing_can_be_filtered_by_category(): void
    {
        $laptops = Category::factory()->create(['name' => 'Laptops']);
        $phones = Category::factory()->create(['name' => 'Smartphones']);

        Product::factory()->for($laptops)->create(['name' => 'TechBook Air 13']);
        Product::factory()->for($phones)->create(['name' => 'SmartPhone Lite']);

        $this->get(route('products.index', ['category' => $laptops->id]))
            ->assertOk()
            ->assertSee('TechBook Air 13')
            ->assertDontSee('SmartPhone Lite');
    }

    public function test_product_listing_can_be_searched(): void
    {
        Product::factory()->create(['name' => 'Wireless Mouse']);
        Product::factory()->create(['name' => 'Laser Printer']);

        $this->get(route('products.index', ['search' => 'mouse']))
            ->assertOk()
            ->assertSee('Wireless Mouse')
            ->assertDontSee('Laser Printer');
    }

    public function test_product_listing_can_be_sorted_by_price(): void
    {
        Product::factory()->create(['name' => 'Cheap Item', 'price' => 100]);
        Product::factory()->create(['name' => 'Pricey Item', 'price' => 90000]);

        $response = $this->get(route('products.index', ['sort' => 'price_low']))->assertOk();

        $this->assertLessThan(
            strpos($response->getContent(), 'Pricey Item'),
            strpos($response->getContent(), 'Cheap Item'),
        );
    }

    public function test_product_detail_page_is_rendered(): void
    {
        $product = Product::factory()->create(['name' => '1TB SSD']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('1TB SSD');
    }

    public function test_missing_product_returns_404(): void
    {
        $this->get('/products/99999')->assertNotFound();
    }
}
