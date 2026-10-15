<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * The wholesalers and distributors the shop buys from.
     *
     * The suppliers screen is a later phase, but the product form and the
     * product filter both need something to choose from, so a starter list is
     * seeded here. Like the category seeder it is safe to run twice.
     */
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'Sahara Technologies',
                'phone' => '+254 722 000 101',
                'email' => 'sales@saharatech.co.ke',
                'address' => 'Luthuli Avenue, Nairobi',
                'notes' => 'Laptops and business machines. Delivers within two days.',
            ],
            [
                'name' => 'PhoneHub Distributors',
                'phone' => '+254 733 000 202',
                'email' => 'orders@phonehub.co.ke',
                'address' => 'Ronald Ngala Street, Nairobi',
                'notes' => 'Handsets and phone accessories.',
            ],
            [
                'name' => 'NetGear Kenya',
                'phone' => '+254 711 000 303',
                'email' => 'info@netgearkenya.co.ke',
                'address' => 'Kirinyaga Road, Nairobi',
                'notes' => 'Routers, switches and cabling.',
            ],
            [
                'name' => 'PowerPoint Supplies',
                'phone' => '+254 700 000 404',
                'email' => 'supply@powerpoint.co.ke',
                'address' => 'Industrial Area, Nairobi',
                'notes' => 'Chargers, adaptors and power banks.',
            ],
            [
                'name' => 'Nakuru Electronics',
                'phone' => '+254 755 000 505',
                'email' => 'nakuruelectronics@gmail.com',
                'address' => 'Kenyatta Avenue, Nakuru',
                'notes' => 'General accessories. Good prices on cables.',
            ],
            [
                'name' => 'Coast Computer Mart',
                'phone' => '+254 744 000 606',
                'email' => 'sales@coastcomputermart.co.ke',
                'address' => 'Nyerere Avenue, Mombasa',
                'notes' => 'Second source for laptops and peripherals.',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::query()->updateOrCreate(
                ['name' => $supplier['name']],
                $supplier,
            );
        }
    }
}
