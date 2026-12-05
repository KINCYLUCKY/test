<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Access and rendering
    |--------------------------------------------------------------------------
    */

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->get(route('customers.create'))->assertRedirect(route('login'));
    }

    public function test_every_customer_screen_renders_for_staff(): void
    {
        $customer = Customer::factory()->create(['name' => 'Wanjiku Kamau']);
        $staff = $this->staff();

        $this->actingAs($staff)->get(route('customers.index'))->assertOk()->assertSee('Wanjiku Kamau');
        $this->actingAs($staff)->get(route('customers.create'))->assertOk();
        $this->actingAs($staff)->get(route('customers.show', $customer))->assertOk()->assertSee('Wanjiku Kamau');
        $this->actingAs($staff)->get(route('customers.edit', $customer))->assertOk();
    }

    public function test_the_customer_page_shows_their_purchases_and_debts(): void
    {
        $customer = Customer::factory()->create();

        Sale::factory()->for($customer)->create(['invoice_number' => 'INV-CUST-0001', 'total' => 990]);

        $this->actingAs($this->staff())
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('INV-CUST-0001')
            ->assertSee('KSh 990.00');
    }

    /*
    |--------------------------------------------------------------------------
    | Adding and editing
    |--------------------------------------------------------------------------
    */

    public function test_a_customer_can_be_added(): void
    {
        $this->actingAs($this->staff())
            ->post(route('customers.store'), [
                'name' => 'Amina Hassan',
                'phone' => '0734 567 890',
                'email' => 'amina@example.com',
                'address' => 'Mombasa',
                'notes' => 'Prefers M-Pesa.',
            ])
            ->assertRedirect(route('customers.show', Customer::first()));

        $this->assertDatabaseHas('customers', [
            'name' => 'Amina Hassan',
            'phone' => '0734 567 890',
            'email' => 'amina@example.com',
            'credit_balance' => 0,
        ]);
    }

    public function test_a_customer_needs_a_name_and_a_phone_number(): void
    {
        $this->actingAs($this->staff())
            ->post(route('customers.store'), ['name' => '', 'phone' => ''])
            ->assertSessionHasErrors(['name', 'phone']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_a_phone_number_cannot_be_used_twice(): void
    {
        Customer::factory()->create(['phone' => '0712 345 678']);

        $this->actingAs($this->staff())
            ->post(route('customers.store'), [
                'name' => 'Someone Else',
                'phone' => '0712 345 678',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_a_customer_can_be_edited(): void
    {
        $customer = Customer::factory()->create(['name' => 'Old Name', 'phone' => '0712 000 000']);

        $this->actingAs($this->staff())
            ->put(route('customers.update', $customer), [
                'name' => 'New Name',
                'phone' => '0712 000 000',
                'email' => 'new@example.com',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $customer->refresh();

        $this->assertSame('New Name', $customer->name);
        $this->assertSame('new@example.com', $customer->email);
    }

    public function test_editing_a_customer_does_not_clash_with_their_own_phone(): void
    {
        $customer = Customer::factory()->create(['phone' => '0712 345 678']);

        $this->actingAs($this->staff())
            ->put(route('customers.update', $customer), [
                'name' => 'Same Phone',
                'phone' => '0712 345 678',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('customers.show', $customer));
    }

    /*
    |--------------------------------------------------------------------------
    | Searching and archiving
    |--------------------------------------------------------------------------
    */

    public function test_the_list_can_be_searched_by_name_or_phone(): void
    {
        Customer::factory()->create(['name' => 'Wanjiku Kamau', 'phone' => '0712 345 678']);
        Customer::factory()->create(['name' => 'Peter Mwangi', 'phone' => '0745 678 901']);
        $staff = $this->staff();

        $this->actingAs($staff)
            ->get(route('customers.index', ['search' => 'Wanjiku']))
            ->assertOk()
            ->assertViewHas('customers', fn ($customers) => $customers->total() === 1);

        $this->actingAs($staff)
            ->get(route('customers.index', ['search' => '0745']))
            ->assertOk()
            ->assertViewHas('customers', fn ($customers) => $customers->total() === 1);
    }

    public function test_a_member_of_staff_cannot_archive_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->staff())
            ->delete(route('customers.destroy', $customer))
            ->assertForbidden();

        $this->assertNotSoftDeleted($customer);
    }

    public function test_an_admin_can_archive_a_customer_who_owes_nothing(): void
    {
        $customer = Customer::factory()->create(['credit_balance' => 0]);

        $this->actingAs($this->admin())
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'));

        $this->assertSoftDeleted($customer);
    }

    public function test_a_customer_who_owes_money_cannot_be_archived(): void
    {
        $customer = Customer::factory()->create(['credit_balance' => 1500]);

        $this->actingAs($this->admin())
            ->delete(route('customers.destroy', $customer))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($customer);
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
