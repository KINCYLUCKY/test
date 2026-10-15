<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * The default application settings.
     *
     * updateOrCreate keeps this seeder safe to run repeatedly.
     */
    public function run(): void
    {
        $settings = [
            'business_name' => 'Balsheet',
            'vat_rate' => '16',
            'low_stock_threshold' => '5',
            'receipt_footer' => 'Thank you for shopping with us. Goods sold are not returnable after 7 days.',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
