<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }

    public function test_every_catalogue_screen_renders_for_staff(): void
    {
        $product = Product::factory()->create();
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('products.index'))->assertOk()->assertSee('Add product');
        $this->actingAs($staff)->get(route('products.create'))->assertOk();
        $this->actingAs($staff)->get(route('products.show', $product))->assertOk()->assertSee($product->name);
        $this->actingAs($staff)->get(route('products.edit', $product))->assertOk();
    }

    public function test_the_show_page_lists_stock_movements_and_sales(): void
    {
        $product = Product::factory()->create();
        $staff = $this->staff();

        StockMovement::create([
            'product_id' => $product->id,
            'type' => StockMovementType::In,
            'quantity' => 40,
            'reason' => 'Delivery from supplier',
            'user_id' => $staff->id,
        ]);

        SaleItem::factory()->for($product)->create([
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => 500,
            'subtotal' => 1000,
        ]);

        $this->actingAs($staff)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Delivery from supplier')
            ->assertSee('Walk-in');
    }

    /*
    |--------------------------------------------------------------------------
    | Index: search, filters, sort, paging
    |--------------------------------------------------------------------------
    */

    public function test_the_catalogue_can_be_searched_by_name_sku_or_barcode(): void
    {
        Product::factory()->create(['name' => 'Archer C6 Router', 'sku' => 'AAA-1111-ZZ', 'barcode' => '1111111111116']);
        Product::factory()->create(['name' => 'Tenda Router', 'sku' => 'BBB-2222-YY', 'barcode' => '2222222222228']);

        $staff = $this->staff();

        // By name.
        $this->actingAs($staff)
            ->get(route('products.index', ['search' => 'Archer']))
            ->assertOk()
            ->assertSee('Archer C6 Router')
            ->assertDontSee('Tenda Router');

        // By SKU.
        $this->actingAs($staff)
            ->get(route('products.index', ['search' => 'BBB-2222']))
            ->assertOk()
            ->assertSee('Tenda Router')
            ->assertDontSee('Archer C6 Router');

        // By barcode.
        $this->actingAs($staff)
            ->get(route('products.index', ['search' => '1111111111116']))
            ->assertOk()
            ->assertSee('Archer C6 Router')
            ->assertDontSee('Tenda Router');
    }

    public function test_the_stock_filter_separates_in_low_and_out_of_stock(): void
    {
        Product::factory()->create(['name' => 'Healthy Item', 'stock_quantity' => 30, 'reorder_level' => 5]);
        Product::factory()->create(['name' => 'Running Low', 'stock_quantity' => 5, 'reorder_level' => 5]);
        Product::factory()->create(['name' => 'Shelf Empty', 'stock_quantity' => 0, 'reorder_level' => 5]);

        $staff = $this->staff();

        $this->actingAs($staff)
            ->get(route('products.index', ['stock' => 'in']))
            ->assertOk()
            ->assertSee('Healthy Item')
            ->assertDontSee('Running Low')
            ->assertDontSee('Shelf Empty');

        $this->actingAs($staff)
            ->get(route('products.index', ['stock' => 'low']))
            ->assertOk()
            ->assertSee('Running Low')
            ->assertSee('Shelf Empty')
            ->assertDontSee('Healthy Item');

        $this->actingAs($staff)
            ->get(route('products.index', ['stock' => 'out']))
            ->assertOk()
            ->assertSee('Shelf Empty')
            ->assertDontSee('Healthy Item')
            ->assertDontSee('Running Low');
    }

    public function test_the_catalogue_can_be_filtered_by_category_and_supplier(): void
    {
        $wanted = Product::factory()->create(['name' => 'Wanted Product']);
        Product::factory()->create(['name' => 'Unwanted Product']);

        $staff = $this->staff();

        $this->actingAs($staff)
            ->get(route('products.index', ['category' => $wanted->category_id]))
            ->assertOk()
            ->assertSee('Wanted Product')
            ->assertDontSee('Unwanted Product');

        $this->actingAs($staff)
            ->get(route('products.index', ['supplier' => $wanted->supplier_id]))
            ->assertOk()
            ->assertSee('Wanted Product')
            ->assertDontSee('Unwanted Product');
    }

    public function test_the_catalogue_can_be_sorted_by_margin(): void
    {
        Product::factory()->create(['name' => 'Thin Margin', 'buying_price' => 1000, 'selling_price' => 1100]);
        Product::factory()->create(['name' => 'Fat Margin', 'buying_price' => 1000, 'selling_price' => 5000]);

        $response = $this->actingAs($this->staff())
            ->get(route('products.index', ['sort' => 'margin', 'direction' => 'desc']))
            ->assertOk();

        $names = $response->viewData('products')->pluck('name')->all();

        $this->assertSame('Fat Margin', $names[0]);
    }

    public function test_an_unknown_sort_column_falls_back_to_the_name(): void
    {
        Product::factory()->create(['name' => 'Zebra Item']);
        Product::factory()->create(['name' => 'Aardvark Item']);

        $response = $this->actingAs($this->staff())
            ->get(route('products.index', ['sort' => 'drop table products']))
            ->assertOk();

        $names = $response->viewData('products')->pluck('name')->all();

        $this->assertSame(['Aardvark Item', 'Zebra Item'], $names);
    }

    public function test_the_catalogue_is_paginated_and_remembers_the_filters(): void
    {
        Product::factory()->count(20)->create();

        $response = $this->actingAs($this->staff())->get(route('products.index'))->assertOk();

        $this->assertCount(15, $response->viewData('products')->items());

        // Page two links must carry the search term, or the user loses it.
        $this->actingAs($this->staff())
            ->get(route('products.index', ['search' => 'SKU', 'page' => 2]))
            ->assertOk()
            ->assertSee('search=SKU', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Trash
    |--------------------------------------------------------------------------
    */

    public function test_only_an_administrator_can_look_in_the_trash(): void
    {
        Product::factory()->create(['name' => 'Still Here']);
        Product::factory()->create(['name' => 'Gone Away'])->delete();

        $this->actingAs($this->admin())
            ->get(route('products.index', ['trashed' => 1]))
            ->assertOk()
            ->assertSee('Gone Away')
            ->assertDontSee('Still Here');

        // A staff member who edits the address bar by hand is ignored.
        $this->actingAs($this->staff())
            ->get(route('products.index', ['trashed' => 1]))
            ->assertOk()
            ->assertSee('Still Here')
            ->assertDontSee('Gone Away');
    }

    /*
    |--------------------------------------------------------------------------
    | Creating
    |--------------------------------------------------------------------------
    */

    public function test_a_product_can_be_created(): void
    {
        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $product = Product::query()->where('sku', 'PRD-0001')->firstOrFail();

        $this->assertSame('Test Product', $product->name);
        $this->assertSame('1000.00', $product->buying_price);
        $this->assertSame(10, $product->stock_quantity);
        $this->assertTrue($product->is_active);
    }

    public function test_a_blank_sku_is_generated_and_the_next_one_follows_on(): void
    {
        Product::factory()->create(['sku' => 'PRD-0007']);

        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload(['name' => 'First']))
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['name' => 'First', 'sku' => 'PRD-0008']);

        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload(['name' => 'Second']))
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['name' => 'Second', 'sku' => 'PRD-0009']);
    }

    public function test_opening_stock_is_written_into_the_movement_history(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post(route('products.store'), $this->storePayload(['stock_quantity' => 25]))
            ->assertRedirect();

        $product = Product::query()->where('sku', 'PRD-0001')->firstOrFail();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::In->value,
            'quantity' => 25,
            'reason' => 'Opening stock',
            'user_id' => $staff->id,
        ]);
    }

    public function test_a_product_needs_a_name_and_prices_above_zero(): void
    {
        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload([
                'name' => '',
                'buying_price' => 0,
                'selling_price' => -5,
            ]))
            ->assertSessionHasErrors(['name', 'buying_price', 'selling_price']);
    }

    public function test_a_duplicate_sku_or_barcode_is_rejected(): void
    {
        Product::factory()->create(['sku' => 'PRD-0100', 'barcode' => '9999999999994']);

        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload(['sku' => 'PRD-0100']))
            ->assertSessionHasErrors('sku');

        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload(['sku' => '', 'barcode' => '9999999999994']))
            ->assertSessionHasErrors('barcode');
    }

    public function test_selling_below_the_buying_price_is_only_a_warning(): void
    {
        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload([
                'buying_price' => 5000,
                'selling_price' => 4000,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_a_photo_can_be_uploaded_with_a_product(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('products.store'), $this->storePayload([
                'image' => UploadedFile::fake()->image('mouse.jpg'),
            ]))
            ->assertSessionHasNoErrors();

        $product = Product::query()->where('sku', 'PRD-0001')->firstOrFail();

        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    /*
    |--------------------------------------------------------------------------
    | Editing
    |--------------------------------------------------------------------------
    */

    public function test_a_product_can_be_edited(): void
    {
        $product = Product::factory()->create(['name' => 'Before']);

        $this->actingAs($this->admin())
            ->put(route('products.update', $product), $this->payload($product, ['name' => 'After']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('products.show', $product));

        $this->assertSame('After', $product->fresh()->name);
    }

    public function test_a_product_keeps_its_own_sku_and_barcode_when_it_is_edited(): void
    {
        $product = Product::factory()->create(['sku' => 'PRD-0101', 'barcode' => '2000000000017']);

        $this->actingAs($this->admin())
            ->put(route('products.update', $product), $this->payload($product, ['name' => 'Renamed']))
            ->assertSessionHasNoErrors();

        $this->assertSame('PRD-0101', $product->fresh()->sku);
    }

    public function test_clearing_the_sku_on_an_edit_keeps_the_existing_code(): void
    {
        $product = Product::factory()->create(['sku' => 'PRD-0102']);

        $this->actingAs($this->admin())
            ->put(route('products.update', $product), $this->payload($product, ['sku' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame('PRD-0102', $product->fresh()->sku);
    }

    public function test_stock_cannot_be_edited_from_the_product_form(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 25]);

        $this->actingAs($this->admin())
            ->put(route('products.update', $product), $this->payload($product, ['stock_quantity' => 999]))
            ->assertRedirect();

        $this->assertSame(25, $product->fresh()->stock_quantity);
    }

    public function test_a_staff_member_cannot_change_a_price(): void
    {
        $product = Product::factory()->create(['buying_price' => 1000, 'selling_price' => 1500]);

        $this->actingAs($this->staff())
            ->put(route('products.update', $product), $this->payload($product, [
                'buying_price' => 1200,
                'selling_price' => 9000,
            ]))
            ->assertSessionHasErrors(['buying_price', 'selling_price']);

        $this->assertSame('1000.00', $product->fresh()->buying_price);
        $this->assertSame('1500.00', $product->fresh()->selling_price);
    }

    public function test_a_staff_member_can_still_edit_everything_else(): void
    {
        $product = Product::factory()->create(['buying_price' => 1000, 'selling_price' => 1500]);

        $this->actingAs($this->staff())
            ->put(route('products.update', $product), $this->payload($product, [
                'name' => 'Renamed By Staff',
                'reorder_level' => 12,
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('Renamed By Staff', $product->fresh()->name);
        $this->assertSame(12, $product->fresh()->reorder_level);
    }

    public function test_an_administrator_can_change_a_price(): void
    {
        $product = Product::factory()->create(['buying_price' => 1000, 'selling_price' => 1500]);

        $this->actingAs($this->admin())
            ->put(route('products.update', $product), $this->payload($product, ['selling_price' => 1750]))
            ->assertSessionHasNoErrors();

        $this->assertSame('1750.00', $product->fresh()->selling_price);
    }

    /*
    |--------------------------------------------------------------------------
    | Activating, deleting and restoring
    |--------------------------------------------------------------------------
    */

    public function test_a_product_can_be_switched_off_from_its_page(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($this->staff())
            ->patch(route('products.toggle-active', $product))
            ->assertRedirect();

        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_only_an_administrator_can_delete_a_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->staff())
            ->delete(route('products.destroy', $product))
            ->assertForbidden();

        $this->assertNotSoftDeleted($product);

        $this->actingAs($this->admin())
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted($product);
    }

    public function test_only_an_administrator_can_restore_a_product(): void
    {
        $product = Product::factory()->create();
        $product->delete();

        $this->actingAs($this->staff())
            ->patch(route('products.restore', $product))
            ->assertForbidden();

        $this->assertSoftDeleted($product);

        $this->actingAs($this->admin())
            ->patch(route('products.restore', $product))
            ->assertRedirect();

        $this->assertNotSoftDeleted($product);
    }

    /*
    |--------------------------------------------------------------------------
    | Bulk actions
    |--------------------------------------------------------------------------
    */

    public function test_bulk_deactivation_switches_the_selected_products_off(): void
    {
        $products = Product::factory()->count(3)->create(['is_active' => true]);

        $this->actingAs($this->staff())
            ->post(route('products.bulk'), [
                'action' => 'deactivate',
                'ids' => $products->pluck('id')->all(),
            ])
            ->assertRedirect();

        $this->assertSame(0, Product::query()->where('is_active', true)->count());
    }

    public function test_bulk_delete_is_refused_for_staff_but_allowed_for_an_administrator(): void
    {
        $products = Product::factory()->count(2)->create();

        $this->actingAs($this->staff())
            ->post(route('products.bulk'), [
                'action' => 'delete',
                'ids' => $products->pluck('id')->all(),
            ])
            ->assertForbidden();

        $this->assertSame(2, Product::query()->count());

        $this->actingAs($this->admin())
            ->post(route('products.bulk'), [
                'action' => 'delete',
                'ids' => $products->pluck('id')->all(),
            ])
            ->assertRedirect();

        $this->assertSame(0, Product::query()->count());
        $this->assertSame(2, Product::withTrashed()->count());
    }

    public function test_a_bulk_action_needs_at_least_one_product(): void
    {
        $this->actingAs($this->admin())
            ->post(route('products.bulk'), ['action' => 'activate'])
            ->assertSessionHasErrors('ids');
    }

    /*
    |--------------------------------------------------------------------------
    | Export, barcodes and QR codes
    |--------------------------------------------------------------------------
    */

    public function test_the_filtered_catalogue_can_be_exported_as_csv(): void
    {
        Product::factory()->create(['name' => 'Exported Widget', 'sku' => 'PRD-0099', 'buying_price' => 700, 'selling_price' => 1000]);
        Product::factory()->create(['name' => 'Hidden Widget', 'sku' => 'PRD-0098']);

        $response = $this->actingAs($this->staff())
            ->get(route('products.export', ['search' => 'Exported']))
            ->assertOk();

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();

        $this->assertStringContainsString('SKU,Name', $csv);
        $this->assertStringContainsString('Exported Widget', $csv);
        $this->assertStringContainsString('700.00', $csv);
        $this->assertStringNotContainsString('Hidden Widget', $csv);
    }

    public function test_the_barcode_and_qr_code_are_served_as_svg_images(): void
    {
        $product = Product::factory()->create(['barcode' => '2000000000017']);
        $staff = $this->staff();

        $barcode = $this->actingAs($staff)->get(route('products.barcode', $product))->assertOk();

        $this->assertStringContainsString('image/svg+xml', $barcode->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $barcode->getContent());

        $qr = $this->actingAs($staff)->get(route('products.qrcode', $product))->assertOk();

        $this->assertStringContainsString('image/svg+xml', $qr->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $qr->getContent());
    }

    public function test_a_product_without_a_barcode_labels_itself_with_its_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'PRD-4242', 'barcode' => null]);

        $barcode = $this->actingAs($this->staff())
            ->get(route('products.barcode', $product))
            ->assertOk();

        // The encoded value is printed under the bars.
        $this->assertStringContainsString('PRD-4242', $barcode->getContent());
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    /**
     * Everything the "add a product" form sends.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function storePayload(array $overrides = []): array
    {
        return array_merge([
            'sku' => '',
            'name' => 'Test Product',
            'description' => 'A product used in the tests.',
            'category_id' => null,
            'supplier_id' => null,
            'buying_price' => 1000,
            'selling_price' => 1500,
            'stock_quantity' => 10,
            'reorder_level' => 3,
            'barcode' => '',
            'is_active' => '1',
        ], $overrides);
    }

    /**
     * Everything the "edit a product" form sends.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Product $product, array $overrides = []): array
    {
        return array_merge([
            'sku' => $product->sku,
            'name' => $product->name,
            'description' => $product->description,
            'category_id' => $product->category_id,
            'supplier_id' => $product->supplier_id,
            'buying_price' => $product->buying_price,
            'selling_price' => $product->selling_price,
            'reorder_level' => $product->reorder_level,
            'barcode' => $product->barcode,
            'is_active' => '1',
        ], $overrides);
    }
}
