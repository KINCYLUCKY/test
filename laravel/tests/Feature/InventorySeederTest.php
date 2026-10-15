<?php

namespace Tests\Feature;

use App\Models\Setting;
use Database\Seeders\CategorySeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_seeder_creates_the_standard_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseHas('categories', ['name' => 'Accessories']);
        $this->assertDatabaseHas('categories', ['name' => 'Chargers']);
    }

    public function test_category_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseCount('categories', 5);
    }

    public function test_setting_seeder_creates_the_default_settings(): void
    {
        $this->seed(SettingSeeder::class);

        $this->assertSame('Balsheet', Setting::get('business_name'));
        $this->assertSame('16', Setting::get('vat_rate'));
        $this->assertSame('5', Setting::get('low_stock_threshold'));
        $this->assertNotNull(Setting::get('receipt_footer'));
    }

    public function test_setting_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(SettingSeeder::class);
        $this->seed(SettingSeeder::class);

        $this->assertDatabaseCount('settings', 4);
    }

    public function test_setting_get_falls_back_to_the_given_default(): void
    {
        $this->assertSame('fallback', Setting::get('does_not_exist', 'fallback'));
    }

    public function test_setting_set_creates_then_updates_a_value(): void
    {
        Setting::set('business_name', 'Balsheet Demo');
        Setting::set('business_name', 'Balsheet Ltd');

        $this->assertSame('Balsheet Ltd', Setting::get('business_name'));
        $this->assertDatabaseCount('settings', 1);
    }
}
