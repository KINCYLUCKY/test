<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create();
        $this->actingAs($this->admin, 'admin');
    }

    public function test_products_can_be_listed(): void
    {
        Product::factory()->create(['name' => 'Wireless Keyboard']);

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Wireless Keyboard');
    }

    public function test_product_can_be_created(): void
    {
        $category = Category::factory()->create();

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'TechBook Pro 14',
            'description' => 'A powerful 14-inch laptop.',
            'price' => '85000.00',
            'stock' => 12,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'TechBook Pro 14',
            'category_id' => $category->id,
            'stock' => 12,
        ]);
    }

    public function test_product_requires_a_name_price_and_stock(): void
    {
        $this->post(route('admin.products.store'), [])
            ->assertSessionHasErrors(['name', 'price', 'stock']);
    }

    public function test_product_image_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');

        $this->post(route('admin.products.store'), [
            'name' => 'Monitor 27',
            'price' => '34000',
            'stock' => 7,
            'image' => UploadedFile::fake()->image('monitor.jpg'),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->firstOrFail();

        Storage::disk('public')->assertExists($product->imagePath((string) $product->image));
    }

    public function test_product_can_be_updated(): void
    {
        $product = Product::factory()->create(['name' => 'Old Name', 'stock' => 1]);

        $this->put(route('admin.products.update', $product), [
            'name' => 'New Name',
            'price' => '1234',
            'stock' => 9,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'New Name',
            'stock' => 9,
        ]);
    }

    public function test_product_can_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
    }

    public function test_category_can_be_created_and_deleted(): void
    {
        $this->post(route('admin.categories.store'), [
            'name' => 'Networking',
            'description' => 'Routers and switches.',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->sole();

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertModelMissing($category);
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Networking']);

        $this->post(route('admin.categories.store'), ['name' => 'Networking'])
            ->assertSessionHasErrors('name');
    }

    public function test_admin_pages_require_authentication(): void
    {
        auth('admin')->logout();

        $this->get(route('admin.products.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.messages.index'))->assertRedirect(route('admin.login'));
    }
}
