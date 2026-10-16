<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access and rendering
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('suppliers.index'))->assertRedirect(route('login'));
        $this->get(route('suppliers.create'))->assertRedirect(route('login'));
    }

    public function test_every_supplier_screen_renders_for_an_admin(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Sahara Technologies']);

        $this->actingAs($this->admin())->get(route('suppliers.index'))->assertOk()->assertSee('Sahara Technologies');
        $this->actingAs($this->admin())->get(route('suppliers.create'))->assertOk();
        $this->actingAs($this->admin())->get(route('suppliers.show', $supplier))->assertOk()->assertSee('Sahara Technologies');
        $this->actingAs($this->admin())->get(route('suppliers.edit', $supplier))->assertOk();
    }

    public function test_staff_cannot_reach_any_supplier_screen(): void
    {
        $supplier = Supplier::factory()->create();
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('suppliers.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('suppliers.create'))->assertForbidden();
        $this->actingAs($staff)->get(route('suppliers.show', $supplier))->assertForbidden();
        $this->actingAs($staff)->get(route('suppliers.edit', $supplier))->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | The supplier list
    |--------------------------------------------------------------------------
    */

    public function test_the_list_counts_the_products_each_supplier_provides(): void
    {
        $supplier = Supplier::factory()->create();
        Product::factory()->for($supplier)->count(2)->create();

        $this->actingAs($this->admin())
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertViewHas('suppliers', fn ($suppliers): bool => $suppliers->first()->products_count === 2);
    }

    public function test_the_list_can_be_searched_by_name_or_phone(): void
    {
        Supplier::factory()->create(['name' => 'Sahara Technologies', 'phone' => '+254 722 000 101']);
        Supplier::factory()->create(['name' => 'NetGear Kenya', 'phone' => '+254 711 000 303']);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('suppliers.index', ['search' => 'Sahara']))
            ->assertOk()
            ->assertViewHas('suppliers', fn ($suppliers): bool => $suppliers->total() === 1);

        $this->actingAs($admin)
            ->get(route('suppliers.index', ['search' => '711 000']))
            ->assertOk()
            ->assertViewHas('suppliers', fn ($suppliers): bool => $suppliers->total() === 1);
    }

    /*
    |--------------------------------------------------------------------------
    | One supplier
    |--------------------------------------------------------------------------
    */

    public function test_the_show_page_lists_their_products_and_recent_deliveries(): void
    {
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->for($supplier)->create(['name' => 'HP EliteBook 840']);

        StockMovement::factory()->for($product)->create([
            'type' => StockMovementType::In,
            'quantity' => 7,
            'reference' => 'DEL-001',
        ]);

        $this->actingAs($this->admin())
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('HP EliteBook 840')
            ->assertSee('DEL-001')
            ->assertSee('+7');
    }

    public function test_the_show_page_reports_the_value_bought_from_the_supplier(): void
    {
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->for($supplier)->create(['buying_price' => 1000]);

        StockMovement::factory()->for($product)->create([
            'type' => StockMovementType::In,
            'quantity' => 3,
        ]);

        $this->actingAs($this->admin())
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            // 3 delivered at a cost of 1000 each.
            ->assertViewHas('purchasesValue', fn (float $value): bool => $value === 3000.0);
    }

    /*
    |--------------------------------------------------------------------------
    | Adding, editing and removing
    |--------------------------------------------------------------------------
    */

    public function test_a_supplier_can_be_added(): void
    {
        $this->actingAs($this->admin())
            ->post(route('suppliers.store'), [
                'name' => 'PowerPoint Supplies',
                'phone' => '+254 700 000 404',
                'email' => 'supply@powerpoint.co.ke',
                'address' => 'Industrial Area, Nairobi',
                'notes' => 'Chargers and adaptors.',
            ])
            ->assertRedirect(route('suppliers.show', Supplier::first()));

        $this->assertDatabaseHas('suppliers', [
            'name' => 'PowerPoint Supplies',
            'phone' => '+254 700 000 404',
            'email' => 'supply@powerpoint.co.ke',
        ]);
    }

    public function test_a_supplier_needs_a_name_and_a_phone_number(): void
    {
        $this->actingAs($this->admin())
            ->post(route('suppliers.store'), ['name' => '', 'phone' => ''])
            ->assertSessionHasErrors(['name', 'phone']);

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_an_invalid_email_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('suppliers.store'), [
                'name' => 'Bad Email Ltd',
                'phone' => '0700 000 000',
                'email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_a_supplier_can_be_edited(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Old Name', 'phone' => '0700 000 000']);

        $this->actingAs($this->admin())
            ->put(route('suppliers.update', $supplier), [
                'name' => 'New Name',
                'phone' => '0700 000 000',
                'email' => 'new@example.com',
            ])
            ->assertRedirect(route('suppliers.show', $supplier));

        $supplier->refresh();

        $this->assertSame('New Name', $supplier->name);
        $this->assertSame('new@example.com', $supplier->email);
    }

    public function test_a_supplier_without_products_can_be_removed(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_a_supplier_that_still_supplies_products_cannot_be_removed(): void
    {
        $supplier = Supplier::factory()->create();
        Product::factory()->for($supplier)->create();

        $this->actingAs($this->admin())
            ->delete(route('suppliers.destroy', $supplier))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
