<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_first_registered_user_becomes_an_administrator(): void
    {
        $this->post('/register', [
            'name' => 'Shop Owner',
            'email' => 'owner@balsheet.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'owner@balsheet.test',
            'role' => 'admin',
        ]);
    }

    public function test_users_registered_after_the_first_become_staff(): void
    {
        User::factory()->create();

        $this->post('/register', [
            'name' => 'Shop Assistant',
            'email' => 'assistant@balsheet.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'assistant@balsheet.test',
            'role' => 'staff',
        ]);
    }
}
