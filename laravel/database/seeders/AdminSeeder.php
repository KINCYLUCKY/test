<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed the demo administrator account.
     *
     * Credentials: admin / Admin@123
     */
    public function run(): void
    {
        Admin::query()->updateOrCreate(
            ['email' => 'admin@techstore.co.ke'],
            [
                'username' => 'admin',
                'password' => 'Admin@123',
            ],
        );
    }
}
