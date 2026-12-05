<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access and rendering
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('stock.index'))->assertRedirect(route('login'));
        $this->get(route('stock.create'))->assertRedirect(route('login'));
    }

    public function test_every_stock_screen_renders_for_staff(): void
    {
        $product = Product::factory()->create();
        $staff = $this->staff();

        StockMovement::factory()->for($product)->create(['user_id' => $staff->id]);

        $this->actingAs($staff)->get(route('stock.index'))->assertOk()->assertSee('Record movement');
        $this->actingAs($staff)->get(route('stock.create'))->assertOk();
        $this->actingAs($staff)->get(route('stock.product', $product))->assertOk()->assertSee($product->name);
    }

    public function test_the_create_form_opens_on_the_type_from_the_url(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)
            ->get(route('stock.create', ['type' => 'out']))
            ->assertOk()
            ->assertSee("type: 'out'", false);

        // A type the form does not offer falls back to stock in.
        $this->actingAs($staff)
            ->get(route('stock.create', ['type' => 'sale']))
            ->assertOk()
            ->assertSee("type: 'in'", false);
    }

    public function test_the_create_form_preselects_a_product(): void
    {
        $product = Product::factory()->create(['name' => 'Sukari 1kg']);

        $this->actingAs($this->staff())
            ->get(route('stock.create', ['product' => $product->id]))
            ->assertOk()
            ->assertSee('Sukari 1kg');
    }

    /*
    |--------------------------------------------------------------------------
    | Index: filters and summary
    |--------------------------------------------------------------------------
    */

    public function test_the_ledger_lists_each_movement_with_its_product_and_user(): void
    {
        $product = Product::factory()->create(['name' => 'Unga 2kg']);
        $staff = $this->staff();

        StockMovement::factory()->for($product)->create([
            'user_id' => $staff->id,
            'type' => StockMovementType::In,
            'quantity' => 12,
            'reason' => 'Delivery from supplier',
            'reference' => 'INV-77',
        ]);

        $this->actingAs($staff)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Unga 2kg')
            ->assertSee('Delivery from supplier')
            ->assertSee('INV-77')
            ->assertSee('+12');
    }

    public function test_the_ledger_can_be_filtered_by_product(): void
    {
        $wanted = Product::factory()->create(['name' => 'Filter Me']);
        $other = Product::factory()->create(['name' => 'Leave Me']);

        StockMovement::factory()->for($wanted)->create(['reason' => 'Wanted reason']);
        StockMovement::factory()->for($other)->create(['reason' => 'Other reason']);

        // The product filter still lists every product, so the row itself is
        // checked through its reason rather than the product name.
        $this->actingAs($this->staff())
            ->get(route('stock.index', ['product' => $wanted->id]))
            ->assertOk()
            ->assertSee('Wanted reason')
            ->assertDontSee('Other reason');
    }

    public function test_the_ledger_can_be_filtered_by_type(): void
    {
        $product = Product::factory()->create();
        $staff = $this->staff();

        StockMovement::factory()->for($product)->create(['type' => StockMovementType::In, 'reason' => 'Incoming note']);
        StockMovement::factory()->for($product)->out()->create(['user_id' => $staff->id, 'reason' => 'Outgoing note']);

        $this->actingAs($staff)
            ->get(route('stock.index', ['type' => 'in']))
            ->assertOk()
            ->assertSee('Incoming note')
            ->assertDontSee('Outgoing note');
    }

    public function test_the_ledger_can_be_filtered_by_user(): void
    {
        $product = Product::factory()->create();
        $alice = $this->staff();
        $bob = $this->staff();

        StockMovement::factory()->for($product)->create(['user_id' => $alice->id, 'reason' => 'By Alice']);
        StockMovement::factory()->for($product)->create(['user_id' => $bob->id, 'reason' => 'By Bob']);

        $this->actingAs($alice)
            ->get(route('stock.index', ['user' => $alice->id]))
            ->assertOk()
            ->assertSee('By Alice')
            ->assertDontSee('By Bob');
    }

    public function test_the_ledger_can_be_filtered_within_a_date_range(): void
    {
        $product = Product::factory()->create();
        $staff = $this->staff();

        StockMovement::factory()->for($product)->create(['reason' => 'Today movement']);

        $old = StockMovement::factory()->for($product)->create(['reason' => 'Old movement']);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($staff)
            ->get(route('stock.index', ['from' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Today movement')
            ->assertDontSee('Old movement');

        $this->actingAs($staff)
            ->get(route('stock.index', ['to' => now()->subDay()->toDateString()]))
            ->assertOk()
            ->assertSee('Old movement')
            ->assertDontSee('Today movement');
    }

    public function test_an_invalid_date_filter_is_ignored_rather_than_erroring(): void
    {
        $this->actingAs($this->staff())
            ->get(route('stock.index', ['from' => 'not-a-date']))
            ->assertOk();
    }

    public function test_the_summary_totals_stock_in_stock_out_and_the_net_change(): void
    {
        $product = Product::factory()->create();
        $staff = $this->staff();

        StockMovement::factory()->for($product)->create(['quantity' => 30]);
        StockMovement::factory()->for($product)->out()->create(['quantity' => 12]);
        StockMovement::factory()->for($product)->adjustment(-3)->create();

        // A movement from last month must not count towards this month.
        $lastMonth = StockMovement::factory()->for($product)->create(['quantity' => 100]);
        $lastMonth->forceFill(['created_at' => now()->subMonth()])->save();

        // In = 30, Out = 12 + 3, Net = 15.
        $this->actingAs($staff)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Stock in this month')
            ->assertSee('30')
            ->assertSee('15');
    }

    /*
    |--------------------------------------------------------------------------
    | Recording movements
    |--------------------------------------------------------------------------
    */

    public function test_recording_stock_in_increases_the_level_and_writes_a_movement(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);
        $staff = $this->staff();

        $this->actingAs($staff)
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => 25,
                'reason' => 'Delivery from supplier',
                'reference' => 'INV-900',
            ]))
            ->assertRedirect(route('stock.index'));

        $this->assertSame(35, $product->fresh()->stock_quantity);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 25,
            'reason' => 'Delivery from supplier',
            'reference' => 'INV-900',
            'user_id' => $staff->id,
        ]);
    }

    public function test_recording_stock_out_decreases_the_level(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => 4,
            ]))
            ->assertRedirect(route('stock.index'));

        $this->assertSame(6, $product->fresh()->stock_quantity);

        // Stock out is stored as a positive number and shown as a minus.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 4,
        ]);
    }

    public function test_stock_out_cannot_exceed_the_stock_on_hand(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => 5,
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_stock_in_requires_a_positive_quantity(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => 0,
            ]))
            ->assertSessionHasErrors('quantity');

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => -5,
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_an_adjustment_can_set_the_level_to_a_fixed_number(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 8]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'mode' => 'set',
                'quantity' => 20,
                'reason' => 'Stocktake correction',
            ]))
            ->assertRedirect(route('stock.index'));

        $this->assertSame(20, $product->fresh()->stock_quantity);

        // Only the change is logged, signed so a drop reads as a minus.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => 12,
        ]);
    }

    public function test_an_adjustment_can_add_to_the_level(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 8]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'mode' => 'delta',
                'quantity' => 5,
            ]))
            ->assertRedirect(route('stock.index'));

        $this->assertSame(13, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment', 'quantity' => 5]);
    }

    public function test_an_adjustment_can_subtract_from_the_level(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 8]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'mode' => 'delta',
                'quantity' => -3,
            ]))
            ->assertRedirect(route('stock.index'));

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment', 'quantity' => -3]);
    }

    public function test_an_adjustment_that_changes_nothing_is_not_recorded(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 8]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'mode' => 'set',
                'quantity' => 8,
            ]))
            ->assertRedirect(route('stock.index'));

        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_an_adjustment_cannot_push_stock_below_zero(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 4]);

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'mode' => 'set',
                'quantity' => -2,
            ]))
            ->assertSessionHasErrors('quantity');

        // Also by a subtraction big enough to go below zero.
        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'adjustment',
                'mode' => 'delta',
                'quantity' => -10,
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_a_movement_needs_a_product_and_a_whole_quantity(): void
    {
        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => null,
                'quantity' => 'lots',
            ]))
            ->assertSessionHasErrors(['product_id', 'quantity']);
    }

    public function test_the_type_must_be_one_the_form_offers(): void
    {
        $product = Product::factory()->create();

        // "sale" is written by the till, not by hand.
        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'sale',
            ]))
            ->assertSessionHasErrors('type');
    }

    public function test_a_movement_cannot_be_recorded_for_a_deleted_product(): void
    {
        $product = Product::factory()->create();
        $product->delete();

        $this->actingAs($this->staff())
            ->post(route('stock.store'), $this->payload([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => 5,
            ]))
            ->assertSessionHasErrors('product_id');
    }

    /*
    |--------------------------------------------------------------------------
    | One product's ledger
    |--------------------------------------------------------------------------
    */

    public function test_the_product_ledger_only_lists_that_products_movements(): void
    {
        $product = Product::factory()->create(['name' => 'Rice 5kg']);
        $other = Product::factory()->create(['name' => 'Cooking oil']);

        StockMovement::factory()->for($product)->create(['reason' => 'Rice delivery']);
        StockMovement::factory()->for($other)->create(['reason' => 'Oil delivery']);

        $this->actingAs($this->staff())
            ->get(route('stock.product', $product))
            ->assertOk()
            ->assertSee('Rice delivery')
            ->assertDontSee('Oil delivery');
    }

    /*
    |--------------------------------------------------------------------------
    | The product search endpoint
    |--------------------------------------------------------------------------
    */

    public function test_the_product_search_returns_matching_active_products(): void
    {
        Product::factory()->create(['name' => 'Azam Cola', 'sku' => 'AZM-0001', 'stock_quantity' => 24]);
        Product::factory()->create(['name' => 'Tusker Lager', 'sku' => 'TSK-0002']);
        Product::factory()->inactive()->create(['name' => 'Azam Hidden']);

        $response = $this->actingAs($this->staff())
            ->getJson(route('api.products.search', ['q' => 'Azam']))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.name', 'Azam Cola')
            ->assertJsonPath('results.0.stock_quantity', 24);

        $this->assertStringContainsString('KSh', $response->json('results.0.price'));
    }

    public function test_the_product_search_needs_a_signed_in_user(): void
    {
        $this->getJson(route('api.products.search'))->assertUnauthorized();
    }

    /*
    |--------------------------------------------------------------------------
    | The stock service
    |--------------------------------------------------------------------------
    */

    public function test_the_service_writes_the_movement_and_updates_the_product(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $staff = $this->staff();

        $movement = app(StockService::class)->move($product, StockMovementType::In, 7, 'Delivery', $staff->id);

        $this->assertNotNull($movement);
        $this->assertSame(12, $product->fresh()->stock_quantity);
        $this->assertSame(StockMovementType::In, $movement->type);
        $this->assertSame(7, $movement->quantity);
        $this->assertSame($staff->id, $movement->user_id);
    }

    public function test_the_service_falls_back_to_the_signed_in_user(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $staff = $this->staff();

        $this->actingAs($staff);

        $movement = app(StockService::class)->move($product, 'out', 2, 'Damaged');

        $this->assertNotNull($movement);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame($staff->id, $movement->user_id);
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

    /**
     * Everything the "record a movement" form sends.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'in',
            'product_id' => null,
            'mode' => 'delta',
            'quantity' => 5,
            'reason' => 'Restock from supplier',
            'reference' => 'INV-100',
        ], $overrides);
    }
}
