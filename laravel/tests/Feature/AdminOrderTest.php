<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_orders_are_listed(): void
    {
        Order::factory()->create(['order_number' => 'ORD-2026-0042', 'customer_name' => 'Jane Wanjiku']);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('ORD-2026-0042')
            ->assertSee('Jane Wanjiku');
    }

    public function test_orders_can_be_filtered_by_status(): void
    {
        Order::factory()->pending()->create(['order_number' => 'ORD-2026-0007']);
        Order::factory()->create([
            'order_number' => 'ORD-2026-0008',
            'status' => Order::STATUS_COMPLETED,
        ]);

        $this->get(route('admin.orders.index', ['status' => Order::STATUS_COMPLETED]))
            ->assertOk()
            ->assertSee('ORD-2026-0008')
            ->assertDontSee('ORD-2026-0007');
    }

    public function test_order_details_are_shown(): void
    {
        $order = Order::factory()->create(['order_number' => 'ORD-2026-0009']);

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('ORD-2026-0009');
    }

    public function test_order_status_can_be_updated(): void
    {
        $order = Order::factory()->pending()->create();

        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_SHIPPED])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);
    }

    public function test_unknown_status_is_rejected(): void
    {
        $order = Order::factory()->pending()->create();

        $this->patch(route('admin.orders.status', $order), ['status' => 'Teleported'])
            ->assertSessionHasErrors('status');

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_messages_are_listed_and_can_be_deleted(): void
    {
        $message = ContactMessage::factory()->create(['subject' => 'Warranty question']);

        $this->get(route('admin.messages.index'))
            ->assertOk()
            ->assertSee('Warranty question');

        $this->delete(route('admin.messages.destroy', $message))
            ->assertRedirect(route('admin.messages.index'));

        $this->assertModelMissing($message);
    }

    public function test_dashboard_shows_summary_cards(): void
    {
        Order::factory()->create(['total_amount' => 50000, 'status' => Order::STATUS_COMPLETED]);
        Product::factory()->create(['stock' => 2]);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('50,000');
    }
}
