<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The finishing touches: the user manual, page titles, the branded error page,
 * the empty states and the shared confirmation dialog.
 */
class HelpAndPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_help_page_renders_for_staff(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->get(route('help.index'))
            ->assertOk()
            ->assertSee('Help &amp; user manual', false)
            ->assertSee('Selling at the till');
    }

    public function test_the_page_title_carries_the_brand(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertSee('<title>Products — Balsheet</title>', false);
    }

    public function test_a_missing_page_shows_the_branded_error_screen(): void
    {
        $this->get('/a-page-that-does-not-exist')
            ->assertNotFound()
            ->assertSee('We could not find that page');
    }

    public function test_the_layout_includes_the_loading_bar_and_confirmation_dialog(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertSee('id="navigation-progress"', false)
            ->assertSee('Please confirm');
    }

    public function test_an_empty_product_list_shows_a_friendly_empty_state(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('No products here yet');
    }
}
