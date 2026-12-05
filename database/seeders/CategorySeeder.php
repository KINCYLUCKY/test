<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * The standard categories the shop starts with.
     *
     * Uses updateOrCreate so the seeder can be run more than once without
     * creating duplicates.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Accessories', 'description' => 'Keyboards, mice, hubs and other add-ons.'],
            ['name' => 'Routers', 'description' => 'Routers, switches and networking equipment.'],
            ['name' => 'Electronics', 'description' => 'Laptops, phones and tablets.'],
            ['name' => 'Cables', 'description' => 'HDMI, USB, ethernet and power cables.'],
            ['name' => 'Chargers', 'description' => 'Wall chargers, adaptors and power banks.'],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['name' => $category['name']],
                $category,
            );
        }
    }
}
