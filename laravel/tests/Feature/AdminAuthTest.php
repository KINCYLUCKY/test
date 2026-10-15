<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_reachable(): void
    {
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_admin_can_log_in_with_their_username(): void
    {
        $admin = Admin::factory()->create([
            'username' => 'admin',
            'email' => 'admin@techstore.co.ke',
            'password' => 'Admin@123',
        ]);

        $this->post(route('admin.login.store'), [
            'login' => 'admin',
            'password' => 'Admin@123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_admin_can_log_in_with_their_email(): void
    {
        $admin = Admin::factory()->create(['password' => 'Admin@123']);

        $this->post(route('admin.login.store'), [
            'login' => $admin->email,
            'password' => 'Admin@123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_wrong_password_is_rejected(): void
    {
        Admin::factory()->create(['username' => 'admin', 'password' => 'Admin@123']);

        $this->post(route('admin.login.store'), [
            'login' => 'admin',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest('admin');
    }

    public function test_guest_is_redirected_to_the_login_page(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_log_out(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }
}
