<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_is_rendered(): void
    {
        $this->get(route('contact.create'))->assertOk();
    }

    public function test_message_is_stored(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Mercy Achieng',
            'email' => 'mercy@example.com',
            'phone' => '+254 700 111 222',
            'subject' => 'Delivery to Mombasa',
            'message' => 'Do you deliver to Mombasa and how long does it take?',
        ])->assertRedirect(route('contact.create'));

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'mercy@example.com',
            'subject' => 'Delivery to Mombasa',
        ]);
    }

    public function test_message_requires_a_name_email_subject_and_body(): void
    {
        $this->post(route('contact.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertSame(0, ContactMessage::query()->count());
    }
}
