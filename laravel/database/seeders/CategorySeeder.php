<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the shop categories.
     *
     * @var array<int, array{name: string, description: string}>
     */
    private const CATEGORIES = [
        ['name' => 'Laptops', 'description' => 'Notebooks and ultrabooks for work, study and entertainment.'],
        ['name' => 'Smartphones', 'description' => 'Latest Android and iOS smartphones at great prices.'],
        ['name' => 'Tablets', 'description' => 'Tablets for reading, drawing, browsing and media.'],
        ['name' => 'Accessories', 'description' => 'Keyboards, mice, hubs, chargers and everyday add-ons.'],
        ['name' => 'Networking', 'description' => 'Routers, switches, extenders and networking gear.'],
        ['name' => 'Printers', 'description' => 'Laser and inkjet printers for home and office.'],
        ['name' => 'Storage', 'description' => 'SSDs, hard drives and portable storage solutions.'],
        ['name' => 'Monitors', 'description' => 'Full HD, QHD and 4K displays for every workflow.'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            Category::query()->updateOrCreate(['name' => $category['name']], $category);
        }
    }
}
