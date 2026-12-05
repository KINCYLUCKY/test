<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Behaviour of the "admin" middleware alias and the sidebar it guards.
 */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_opening_the_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_staff_can_open_the_dashboard(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get('/dashboard');

        $response->assertOk();
    }

    public function test_admin_can_open_the_settings_screen(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/settings');

        $response->assertOk();
    }

    public function test_staff_cannot_open_the_settings_screen(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get('/settings');

        $response->assertForbidden();
    }

    public function test_admin_can_open_the_suppliers_screen(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/suppliers');

        $response->assertOk();
    }

    public function test_staff_cannot_open_the_suppliers_screen(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get('/suppliers');

        $response->assertForbidden();
    }

    public function test_sidebar_hides_admin_only_links_from_staff(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee(route('settings.index'), false);
        $response->assertDontSee(route('suppliers.index'), false);
    }

    public function test_sidebar_shows_admin_only_links_to_an_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee(route('settings.index'), false);
        $response->assertSee(route('suppliers.index'), false);
    }
}
