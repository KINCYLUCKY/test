<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Debt;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CustomerSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SaleSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\StaffUserSeeder;
use Database\Seeders\SupplierSeeder;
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
        // The receipt header and the till's VAT switch read these too.
        $this->assertNotNull(Setting::get('business_address'));
        $this->assertNotNull(Setting::get('business_phone'));
        $this->assertNotNull(Setting::get('business_email'));
        $this->assertSame('5', Setting::get('default_reorder_level'));
        $this->assertTrue(Setting::bool('vat_registered'));
        $this->assertTrue(Setting::bool('receipt_show_logo'));
    }

    public function test_setting_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(SettingSeeder::class);
        $this->seed(SettingSeeder::class);

        $this->assertDatabaseCount('settings', 11);
    }

    public function test_a_setting_can_be_read_as_a_switch(): void
    {
        Setting::set('vat_registered', '0');

        $this->assertFalse(Setting::bool('vat_registered'));

        // A key that was never written falls back to the given default.
        $this->assertTrue(Setting::bool('not_set', true));
        $this->assertFalse(Setting::bool('not_set'));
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

    public function test_customer_seeder_creates_customers_and_some_debts(): void
    {
        $this->seed(CustomerSeeder::class);

        $this->assertDatabaseCount('customers', 8);
        // Four of them buy on credit, so the aging report has something to show.
        $this->assertDatabaseCount('debts', 4);
        $this->assertDatabaseHas('customers', ['name' => 'Wanjiku Kamau']);
    }

    public function test_customer_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(CustomerSeeder::class);
        $this->seed(CustomerSeeder::class);

        $this->assertDatabaseCount('customers', 8);
        $this->assertDatabaseCount('debts', 4);
    }

    public function test_staff_user_seeder_creates_two_operators(): void
    {
        $this->seed(StaffUserSeeder::class);

        $this->assertSame(2, User::query()->where('role', UserRole::Staff)->count());
        $this->assertDatabaseHas('users', ['email' => 'mary@balsheet.test']);
    }

    public function test_staff_user_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(StaffUserSeeder::class);
        $this->seed(StaffUserSeeder::class);

        $this->assertSame(2, User::query()->count());
    }

    public function test_sale_seeder_creates_two_months_of_trading(): void
    {
        $this->seedShop();

        $this->assertGreaterThan(30, Sale::query()->count());
        $this->assertGreaterThan(0, SaleItem::query()->count());
        // Some sales were put on credit, so the debts book grows too.
        $this->assertGreaterThan(4, Debt::query()->count());
    }

    public function test_sale_seeder_does_nothing_when_sales_already_exist(): void
    {
        $this->seedShop();

        $count = Sale::query()->count();

        $this->seed(SaleSeeder::class);

        $this->assertSame($count, Sale::query()->count());
    }

    /**
     * Seed the whole demo shop, in the order DatabaseSeeder uses.
     */
    private function seedShop(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(StaffUserSeeder::class);
        $this->seed(CategorySeeder::class);
        $this->seed(SettingSeeder::class);
        $this->seed(SupplierSeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(CustomerSeeder::class);
        $this->seed(SaleSeeder::class);
    }
}
