<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Twenty demo products so the catalogue, the filters, the barcodes and the
     * dashboard all have something to show.
     *
     * A handful are deliberately low or out of stock so the three stock
     * filters and the red and amber badges can be seen working. Barcodes are
     * proper EAN-13 numbers, check digit and all, so a real scanner reads them.
     *
     * Keyed on the SKU, so running it again updates the same twenty products
     * instead of piling up duplicates.
     */
    public function run(): void
    {
        $staffId = User::query()->orderBy('id')->value('id');

        $categories = Category::query()->pluck('id', 'name');
        $suppliers = Supplier::query()->pluck('id', 'name');

        foreach ($this->products() as $index => $row) {
            $product = Product::query()->updateOrCreate(
                ['sku' => $row['sku']],
                [
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'category_id' => $categories[$row['category']] ?? null,
                    'supplier_id' => $suppliers[$row['supplier']] ?? null,
                    'buying_price' => $row['buying_price'],
                    'selling_price' => $row['selling_price'],
                    'stock_quantity' => $row['stock_quantity'],
                    'reorder_level' => $row['reorder_level'],
                    'barcode' => $this->ean13('2000000000'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)),
                    'is_active' => true,
                ],
            );

            // Opening stock is only written the first time, so re-running the
            // seeder does not flood the movement history.
            if ($product->wasRecentlyCreated && $staffId && $product->stock_quantity > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => StockMovementType::In,
                    'quantity' => $product->stock_quantity,
                    'reason' => 'Opening stock',
                    'user_id' => $staffId,
                ]);
            }
        }
    }

    /**
     * Append the check digit that makes a twelve digit string a valid EAN-13.
     *
     * Digitone odd positions are multiplied by one and even positions by
     * three; the check digit is whatever brings the total up to a multiple of
     * ten. A scanner refuses a barcode whose check digit is wrong, so getting
     * this right is what makes the demo labels real.
     */
    private function ean13(string $base): string
    {
        $sum = 0;

        for ($position = 0; $position < 12; $position++) {
            $sum += (int) $base[$position] * ($position % 2 === 0 ? 1 : 3);
        }

        return $base.((10 - ($sum % 10)) % 10);
    }

    /**
     * The demo catalogue.
     *
     * @return array<int, array<string, mixed>>
     */
    private function products(): array
    {
        return [
            // Electronics
            [
                'sku' => 'PRD-0001',
                'name' => 'HP EliteBook 840 G6 Laptop',
                'description' => 'Core i5, 8GB RAM, 256GB SSD. Business machine with a 14 inch screen.',
                'category' => 'Electronics',
                'supplier' => 'Sahara Technologies',
                'buying_price' => 42000,
                'selling_price' => 52000,
                'stock_quantity' => 6,
                'reorder_level' => 2,
            ],
            [
                'sku' => 'PRD-0002',
                'name' => 'Dell Latitude 5490 Laptop',
                'description' => 'Core i5, 8GB RAM, 500GB hard drive. Popular with students.',
                'category' => 'Electronics',
                'supplier' => 'Sahara Technologies',
                'buying_price' => 38000,
                'selling_price' => 47000,
                'stock_quantity' => 4,
                'reorder_level' => 2,
            ],
            [
                'sku' => 'PRD-0003',
                'name' => 'Samsung Galaxy A15 128GB',
                'description' => 'Dual SIM smartphone with a 6.5 inch screen and a 5000mAh battery.',
                'category' => 'Electronics',
                'supplier' => 'PhoneHub Distributors',
                'buying_price' => 22000,
                'selling_price' => 26500,
                'stock_quantity' => 12,
                'reorder_level' => 4,
            ],
            [
                'sku' => 'PRD-0004',
                'name' => 'Tecno Spark 20C',
                'description' => 'Entry level smartphone with 128GB of storage.',
                'category' => 'Electronics',
                'supplier' => 'PhoneHub Distributors',
                'buying_price' => 12500,
                'selling_price' => 15500,
                'stock_quantity' => 18,
                'reorder_level' => 5,
            ],

            // Routers
            [
                'sku' => 'PRD-0005',
                'name' => 'TP-Link Archer C6 AC1200 Router',
                'description' => 'Dual band wireless router with four antennas and gigabit ports.',
                'category' => 'Routers',
                'supplier' => 'NetGear Kenya',
                'buying_price' => 3200,
                'selling_price' => 4200,
                'stock_quantity' => 15,
                'reorder_level' => 5,
            ],
            [
                'sku' => 'PRD-0006',
                'name' => 'Tenda N301 Wireless Router',
                'description' => 'Single band 300Mbps router. The cheapest way onto Wi-Fi.',
                'category' => 'Routers',
                'supplier' => 'NetGear Kenya',
                'buying_price' => 1400,
                'selling_price' => 2000,
                'stock_quantity' => 22,
                'reorder_level' => 6,
            ],
            [
                'sku' => 'PRD-0007',
                'name' => 'TP-Link TL-SG108 8-Port Switch',
                'description' => 'Unmanaged gigabit switch for small office networks.',
                'category' => 'Routers',
                'supplier' => 'NetGear Kenya',
                'buying_price' => 2800,
                'selling_price' => 3700,
                'stock_quantity' => 9,
                'reorder_level' => 3,
            ],
            [
                // Deliberately empty: shows the red "Out" badge and the
                // "out of stock" filter.
                'sku' => 'PRD-0008',
                'name' => 'MikroTik hAP lite Router',
                'description' => 'Compact router with a built in firewall. Currently out of stock.',
                'category' => 'Routers',
                'supplier' => 'NetGear Kenya',
                'buying_price' => 4500,
                'selling_price' => 5900,
                'stock_quantity' => 0,
                'reorder_level' => 2,
            ],

            // Chargers
            [
                'sku' => 'PRD-0009',
                'name' => 'Samsung 25W Super Fast Charger',
                'description' => 'USB-C wall charger with fast charging support.',
                'category' => 'Chargers',
                'supplier' => 'PowerPoint Supplies',
                'buying_price' => 1600,
                'selling_price' => 2400,
                'stock_quantity' => 30,
                'reorder_level' => 10,
            ],
            [
                'sku' => 'PRD-0010',
                'name' => 'Tecno 10W Wall Charger',
                'description' => 'Standard Micro-USB charger. Sells well with the Spark handsets.',
                'category' => 'Chargers',
                'supplier' => 'PowerPoint Supplies',
                'buying_price' => 550,
                'selling_price' => 900,
                'stock_quantity' => 45,
                'reorder_level' => 15,
            ],
            [
                'sku' => 'PRD-0011',
                'name' => 'Oraimo 20000mAh Power Bank',
                'description' => 'Charges two devices at once and holds enough for a full day out.',
                'category' => 'Chargers',
                'supplier' => 'PowerPoint Supplies',
                'buying_price' => 2600,
                'selling_price' => 3600,
                'stock_quantity' => 11,
                'reorder_level' => 4,
            ],
            [
                // Deliberately at the reorder level: shows the amber "Low"
                // badge and the "low or out of stock" filter.
                'sku' => 'PRD-0012',
                'name' => 'Apple 20W USB-C Power Adapter',
                'description' => 'Genuine Apple adapter. Low on stock, reorder this week.',
                'category' => 'Chargers',
                'supplier' => 'PowerPoint Supplies',
                'buying_price' => 2900,
                'selling_price' => 3900,
                'stock_quantity' => 3,
                'reorder_level' => 5,
            ],

            // Cables
            [
                'sku' => 'PRD-0013',
                'name' => 'HDMI 2.0 Cable 2m',
                'description' => 'Supports 4K at 60Hz. Braided and gold plated.',
                'category' => 'Cables',
                'supplier' => 'Nakuru Electronics',
                'buying_price' => 400,
                'selling_price' => 700,
                'stock_quantity' => 60,
                'reorder_level' => 20,
            ],
            [
                'sku' => 'PRD-0014',
                'name' => 'USB-C to USB-C Cable 1m',
                'description' => '60W fast charging cable with a reinforced braided sleeve.',
                'category' => 'Cables',
                'supplier' => 'Nakuru Electronics',
                'buying_price' => 350,
                'selling_price' => 650,
                'stock_quantity' => 52,
                'reorder_level' => 20,
            ],
            [
                'sku' => 'PRD-0015',
                'name' => 'Cat6 Ethernet Cable 5m',
                'description' => 'Gigabit rated network cable with moulded connectors.',
                'category' => 'Cables',
                'supplier' => 'NetGear Kenya',
                'buying_price' => 450,
                'selling_price' => 800,
                'stock_quantity' => 34,
                'reorder_level' => 12,
            ],
            [
                'sku' => 'PRD-0016',
                'name' => '3-Pin Power Cable 1.5m',
                'description' => 'Kettle lead for desktops, monitors and printers.',
                'category' => 'Cables',
                'supplier' => 'Nakuru Electronics',
                'buying_price' => 250,
                'selling_price' => 500,
                'stock_quantity' => 40,
                'reorder_level' => 15,
            ],

            // Accessories
            [
                'sku' => 'PRD-0017',
                'name' => 'Wireless Mouse 2.4GHz',
                'description' => 'Plug and play USB receiver, runs on one AA battery.',
                'category' => 'Accessories',
                'supplier' => 'Coast Computer Mart',
                'buying_price' => 600,
                'selling_price' => 1100,
                'stock_quantity' => 26,
                'reorder_level' => 10,
            ],
            [
                'sku' => 'PRD-0018',
                'name' => 'Mechanical Keyboard RGB',
                'description' => 'Blue switches with backlighting. Popular with gamers.',
                'category' => 'Accessories',
                'supplier' => 'Coast Computer Mart',
                'buying_price' => 2800,
                'selling_price' => 3900,
                'stock_quantity' => 8,
                'reorder_level' => 3,
            ],
            [
                'sku' => 'PRD-0019',
                'name' => 'USB 3.0 4-Port Hub',
                'description' => 'Adds four USB ports to a laptop. Bus powered, no adapter needed.',
                'category' => 'Accessories',
                'supplier' => 'Coast Computer Mart',
                'buying_price' => 900,
                'selling_price' => 1500,
                'stock_quantity' => 19,
                'reorder_level' => 8,
            ],
            [
                // A second low stock item, this time in Accessories.
                'sku' => 'PRD-0020',
                'name' => 'Laptop Cooling Pad',
                'description' => 'Five quiet fans with adjustable speed. Nearly sold out.',
                'category' => 'Accessories',
                'supplier' => 'Coast Computer Mart',
                'buying_price' => 1200,
                'selling_price' => 1900,
                'stock_quantity' => 2,
                'reorder_level' => 5,
            ],
        ];
    }
}
