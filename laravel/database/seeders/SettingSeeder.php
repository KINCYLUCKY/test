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
            'business_address' => 'Kenyatta Avenue, Nairobi',
            'business_phone' => '0700 000 000',
            'vat_rate' => '16',
            // "1" means the shop is VAT-registered, so the till offers the VAT
            // switch. A shop that is not registered gets a clean total.
            'vat_registered' => '1',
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
