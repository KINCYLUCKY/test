<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The bulk delete tool on the settings screen.
 *
 * The tool is a convenience wrapper around the everyday delete rules, so every
 * test here checks that those rules still hold when several records are sent in
 * one request.
 */
class BulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    */

    public function test_the_settings_screen_shows_the_bulk_delete_tool(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($admin)->get(route('settings.index', ['tab' => 'bulk']));

        $response->assertOk();
        $response->assertSee('Bulk delete');
        $response->assertSee($product->name);
    }

    public function test_staff_cannot_use_the_bulk_delete_tool(): void
    {
        $staff = User::factory()->staff()->create();
        $product = Product::factory()->create();

        $this->actingAs($staff)
            ->delete(route('settings.bulk-delete'), ['bulk' => 'products', 'ids' => [$product->id]])
            ->assertForbidden();

        $this->assertNotSoftDeleted($product);
    }

    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_bulk_delete_products(): void
    {
        $admin = User::factory()->admin()->create();

        $products = Product::factory()->count(3)->create();
        $ids = $products->pluck('id')->all();

        $response = $this->actingAs($admin)
            ->delete(route('settings.bulk-delete'), ['bulk' => 'products', 'ids' => $ids]);

        $response->assertRedirect(route('settings.index', ['tab' => 'bulk', 'bulk' => 'products']));
        $response->assertSessionHas('status', '3 Products moved to the trash.');

        $this->assertSoftDeleted('products', ['id' => $ids[0]]);
        $this->assertSoftDeleted('products', ['id' => $ids[1]]);
        $this->assertSoftDeleted('products', ['id' => $ids[2]]);
    }

    public function test_a_bulk_delete_needs_at_least_one_record(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('settings.bulk-delete'), ['bulk' => 'products'])
            ->assertSessionHasErrors('ids');
    }

    /*
    |--------------------------------------------------------------------------
    | Customers
    |--------------------------------------------------------------------------
    */

    public function test_a_customer_who_owes_money_is_skipped_but_others_are_archived(): void
    {
        $admin = User::factory()->admin()->create();

        $owing = Customer::factory()->create(['credit_balance' => 500]);
        $clear = Customer::factory()->create(['credit_balance' => 0]);

        $response = $this->actingAs($admin)->delete(route('settings.bulk-delete'), [
            'bulk' => 'customers',
            'ids' => [$owing->id, $clear->id],
        ]);

        $response->assertSessionHas('status');

        // The debt is settled later, the customer is not swept away with it.
        $this->assertNotSoftDeleted($owing);
        $this->assertSoftDeleted($clear);

        $message = session('status');

        $this->assertStringContainsString('archived', $message);
        $this->assertStringContainsString($owing->name, $message);
    }

    /*
    |--------------------------------------------------------------------------
    | Suppliers
    |--------------------------------------------------------------------------
    */

    public function test_a_supplier_still_attached_to_products_is_skipped(): void
    {
        $admin = User::factory()->admin()->create();

        $busy = Supplier::factory()->create();
        Product::factory()->create(['supplier_id' => $busy->id]);

        $free = Supplier::factory()->create();

        $this->actingAs($admin)->delete(route('settings.bulk-delete'), [
            'bulk' => 'suppliers',
            'ids' => [$busy->id, $free->id],
        ]);

        // The supplier with products stays (and is reported), the free one goes.
        $this->assertDatabaseHas('suppliers', ['id' => $busy->id]);
        $this->assertDatabaseMissing('suppliers', ['id' => $free->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | Type safety
    |--------------------------------------------------------------------------
    */

    public function test_a_customer_id_sent_as_a_product_deletes_nothing(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $response = $this->actingAs($admin)->delete(route('settings.bulk-delete'), [
            'bulk' => 'products',
            'ids' => [$customer->id],
        ]);

        $response->assertSessionHas('error');

        $this->assertNotSoftDeleted($customer);
    }
}
