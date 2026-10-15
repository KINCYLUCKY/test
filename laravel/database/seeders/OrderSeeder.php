<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Seed two sample orders so the admin dashboard is not empty.
     *
     * @var array<int, array{order: array<string, mixed>, items: array<int, string>}>
     */
    private const ORDERS = [
        [
            'order' => [
                'order_number' => 'ORD-2026-0001',
                'customer_name' => 'Jane Wanjiku',
                'customer_email' => 'jane@example.com',
                'customer_phone' => '+254 712 345 678',
                'delivery_address' => '12 Kimathi Street, Block C',
                'city' => 'Nairobi',
                'notes' => 'Call before delivery',
                'total_amount' => '90000.00',
                'status' => Order::STATUS_COMPLETED,
                'created_at' => '2026-02-03 10:15:00',
            ],
            'items' => ['TechBook Pro 14', 'Wireless Mouse', 'Wi-Fi Extender'],
        ],
        [
            'order' => [
                'order_number' => 'ORD-2026-0002',
                'customer_name' => 'Brian Otieno',
                'customer_email' => 'brian@example.com',
                'customer_phone' => '+254 733 987 654',
                'delivery_address' => 'Moi Avenue, Riverpark Suites',
                'city' => 'Kisumu',
                'notes' => null,
                'total_amount' => '9500.00',
                'status' => Order::STATUS_PENDING,
                'created_at' => '2026-02-05 14:42:00',
            ],
            'items' => ['1TB SSD'],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = Product::query()->get()->keyBy('name');

        foreach (self::ORDERS as $entry) {
            $order = Order::query()->updateOrCreate(
                ['order_number' => $entry['order']['order_number']],
                $entry['order'],
            );

            $order->items()->delete();

            foreach ($entry['items'] as $productName) {
                $product = $products[$productName] ?? null;

                if ($product === null) {
                    continue;
                }

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'price' => $product->price,
                    'subtotal' => $product->price,
                ]);
            }
        }
    }
}
