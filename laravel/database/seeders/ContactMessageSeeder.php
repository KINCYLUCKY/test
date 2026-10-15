<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

class ContactMessageSeeder extends Seeder
{
    /**
     * Seed sample contact messages.
     *
     * @var array<int, array<string, mixed>>
     */
    private const MESSAGES = [
        [
            'name' => 'Mercy Achieng',
            'email' => 'mercy@example.com',
            'phone' => '+254 700 111 222',
            'subject' => 'Delivery to Mombasa',
            'message' => 'Do you deliver to Mombasa and how long does it take?',
            'created_at' => '2026-02-04 08:30:00',
        ],
        [
            'name' => 'Peter Kamau',
            'email' => 'peter@example.com',
            'phone' => null,
            'subject' => 'Warranty question',
            'message' => 'Is the TechBook Pro 14 covered by a one year warranty?',
            'created_at' => '2026-02-06 16:05:00',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::MESSAGES as $message) {
            ContactMessage::query()->updateOrCreate(
                ['email' => $message['email'], 'subject' => $message['subject']],
                $message,
            );
        }
    }
}
