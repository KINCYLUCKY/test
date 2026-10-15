<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the demo product catalogue.
     *
     * @var array<int, array{name: string, category: string, description: string, price: string, stock: int, image: string}>
     */
    private const PRODUCTS = [
        ['name' => 'TechBook Pro 14', 'category' => 'Laptops', 'price' => '85000.00', 'stock' => 12, 'image' => 'techbook-pro-14.svg',
            'description' => 'A powerful 14-inch laptop with a crisp display, fast SSD and all-day battery life. Built for professionals who need performance on the move.'],
        ['name' => 'TechBook Air 13', 'category' => 'Laptops', 'price' => '72000.00', 'stock' => 8, 'image' => 'techbook-air-13.svg',
            'description' => 'Slim and lightweight 13-inch ultrabook that weighs under 1.2 kg. Perfect for students, writers and frequent travellers.'],
        ['name' => 'SmartPhone X', 'category' => 'Smartphones', 'price' => '45000.00', 'stock' => 20, 'image' => 'smartphone-x.svg',
            'description' => 'Flagship smartphone with a 6.5-inch AMOLED display, triple camera system, 5G connectivity and 128GB of storage.'],
        ['name' => 'SmartPhone Lite', 'category' => 'Smartphones', 'price' => '25000.00', 'stock' => 30, 'image' => 'smartphone-lite.svg',
            'description' => 'Affordable everyday smartphone with a large battery, dual cameras and a smooth 90Hz display.'],
        ['name' => 'Android Tablet 10', 'category' => 'Tablets', 'price' => '22000.00', 'stock' => 15, 'image' => 'android-tablet-10.svg',
            'description' => '10-inch Android tablet with a vivid Full HD screen, stereo speakers and 64GB of expandable storage.'],
        ['name' => 'Wireless Router', 'category' => 'Networking', 'price' => '5500.00', 'stock' => 25, 'image' => 'wireless-router.svg',
            'description' => 'Dual-band wireless router covering up to 150 square metres. Easy setup, parental controls and 4 LAN ports.'],
        ['name' => 'Wi-Fi Extender', 'category' => 'Networking', 'price' => '3500.00', 'stock' => 40, 'image' => 'wifi-extender.svg',
            'description' => 'Plug-in Wi-Fi repeater that eliminates dead zones in the home or office. One-touch WPS pairing.'],
        ['name' => 'Laser Printer', 'category' => 'Printers', 'price' => '28000.00', 'stock' => 6, 'image' => 'laser-printer.svg',
            'description' => 'Mono laser printer with crisp 1200 dpi output, automatic double-sided printing and USB plus Wi-Fi connectivity.'],
        ['name' => '1TB SSD', 'category' => 'Storage', 'price' => '9500.00', 'stock' => 18, 'image' => 'ssd-1tb.svg',
            'description' => '1TB SATA solid state drive delivering up to 550MB/s reads. A dramatic speed upgrade for any laptop or desktop.'],
        ['name' => '24-inch Monitor', 'category' => 'Monitors', 'price' => '18000.00', 'stock' => 14, 'image' => 'monitor-24.svg',
            'description' => '24-inch IPS Full HD monitor with slim bezels, 75Hz refresh rate and low blue light mode.'],
        ['name' => 'Wireless Keyboard', 'category' => 'Accessories', 'price' => '2500.00', 'stock' => 35, 'image' => 'wireless-keyboard.svg',
            'description' => 'Slim wireless keyboard with quiet scissor keys, 2.4GHz dongle and up to 12 months of battery life.'],
        ['name' => 'Wireless Mouse', 'category' => 'Accessories', 'price' => '1500.00', 'stock' => 50, 'image' => 'wireless-mouse.svg',
            'description' => 'Ergonomic wireless mouse with adjustable DPI, silent clicks and a comfortable rubberised grip.'],
        ['name' => 'USB-C Hub 6-in-1', 'category' => 'Accessories', 'price' => '3200.00', 'stock' => 22, 'image' => 'usb-c-hub.svg',
            'description' => 'Aluminium USB-C hub with HDMI 4K, two USB 3.0 ports, SD card reader, TF card reader and 100W power delivery.'],
        ['name' => 'SmartPhone Ultra', 'category' => 'Smartphones', 'price' => '62000.00', 'stock' => 5, 'image' => 'smartphone-ultra.svg',
            'description' => 'Premium 6.8-inch smartphone with a 108MP camera, 256GB storage, 5000mAh battery and wireless charging.'],
        ['name' => '27-inch 4K Monitor', 'category' => 'Monitors', 'price' => '34000.00', 'stock' => 7, 'image' => 'monitor-27-4k.svg',
            'description' => '27-inch 4K UHD professional display with 99% sRGB coverage, HDR support and an adjustable ergonomic stand.'],
        ['name' => 'Gigabit Switch 8-Port', 'category' => 'Networking', 'price' => '4800.00', 'stock' => 20, 'image' => 'gigabit-switch.svg',
            'description' => '8-port gigabit desktop switch with plug-and-play setup and energy efficient networking for home or office.'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'name');

        foreach (self::PRODUCTS as $product) {
            Product::query()->updateOrCreate(
                ['name' => $product['name']],
                [
                    'category_id' => $categories[$product['category']] ?? null,
                    'description' => $product['description'],
                    'price' => $product['price'],
                    'stock' => $product['stock'],
                    'image' => $product['image'],
                ],
            );
        }
    }
}
