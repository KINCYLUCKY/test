<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Two members of staff so the role-based screens and the "sales by cashier"
 * report have more than one person to talk about.
 *
 * The password is the same as the administrator's, for a demo. updateOrCreate
 * keeps this seeder safe to run repeatedly.
 */
class StaffUserSeeder extends Seeder
{
    /**
     * The till operators. Credentials: {email} / password
     *
     * @var array<int, array{name: string, email: string}>
     */
    private const STAFF = [
        ['name' => 'Mary Wambui', 'email' => 'mary@balsheet.test'],
        ['name' => 'John Otieno', 'email' => 'john@balsheet.test'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::STAFF as $member) {
            User::query()->updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'password' => 'password',
                    'role' => UserRole::Staff,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
