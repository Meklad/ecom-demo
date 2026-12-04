<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        /** @var array<int, array{name: string, sku: string, price: float, stock_quantity: int, is_active: bool}> $products */
        $products = [
            ['name' => 'Logitech MX Master 3S Wireless Mouse',     'sku' => 'PRD-001', 'price' => 4299.00,  'stock_quantity' => 42,  'is_active' => true],
            ['name' => 'Keychron K8 Pro Mechanical Keyboard',      'sku' => 'PRD-002', 'price' => 6450.00,  'stock_quantity' => 18,  'is_active' => true],
            ['name' => 'Anker 7-in-1 USB-C Hub',                   'sku' => 'PRD-003', 'price' => 1850.00,  'stock_quantity' => 65,  'is_active' => true],
            ['name' => 'Rain Design mStand Laptop Stand',          'sku' => 'PRD-004', 'price' => 2275.00,  'stock_quantity' => 27,  'is_active' => true],
            ['name' => 'Logitech C920 HD Pro Webcam',              'sku' => 'PRD-005', 'price' => 3100.00,  'stock_quantity' => 0,   'is_active' => false],
            ['name' => 'Apple AirPods Pro (2nd Gen)',              'sku' => 'PRD-006', 'price' => 12999.00, 'stock_quantity' => 23,  'is_active' => true],
            ['name' => 'Sony WH-1000XM5 Headphones',               'sku' => 'PRD-007', 'price' => 17499.00, 'stock_quantity' => 11,  'is_active' => true],
            ['name' => 'Samsung T7 Portable SSD 1TB',              'sku' => 'PRD-008', 'price' => 5299.00,  'stock_quantity' => 34,  'is_active' => true],
            ['name' => 'SanDisk Ultra 128GB microSD Card',         'sku' => 'PRD-009', 'price' => 649.00,   'stock_quantity' => 150, 'is_active' => true],
            ['name' => 'Anker PowerCore 20000mAh Power Bank',      'sku' => 'PRD-010', 'price' => 1999.00,  'stock_quantity' => 58,  'is_active' => true],
            ['name' => 'Apple 20W USB-C Power Adapter',            'sku' => 'PRD-011', 'price' => 1199.00,  'stock_quantity' => 90,  'is_active' => true],
            ['name' => 'Belkin 3-in-1 MagSafe Charging Stand',     'sku' => 'PRD-012', 'price' => 6999.00,  'stock_quantity' => 9,   'is_active' => true],
            ['name' => 'Dell UltraSharp 27" 4K Monitor U2723QE',   'sku' => 'PRD-013', 'price' => 29999.00, 'stock_quantity' => 6,   'is_active' => true],
            ['name' => 'LG 24" Full HD IPS Monitor',               'sku' => 'PRD-014', 'price' => 6799.00,  'stock_quantity' => 19,  'is_active' => true],
            ['name' => 'TP-Link Archer AX55 Wi-Fi 6 Router',       'sku' => 'PRD-015', 'price' => 4150.00,  'stock_quantity' => 31,  'is_active' => true],
            ['name' => 'JBL Flip 6 Bluetooth Speaker',             'sku' => 'PRD-016', 'price' => 5499.00,  'stock_quantity' => 22,  'is_active' => true],
            ['name' => 'Xiaomi Redmi Buds 5',                      'sku' => 'PRD-017', 'price' => 1499.00,  'stock_quantity' => 77,  'is_active' => true],
            ['name' => 'Samsung Galaxy Watch6 44mm',               'sku' => 'PRD-018', 'price' => 11999.00, 'stock_quantity' => 8,   'is_active' => true],
            ['name' => 'Apple Watch SE 40mm',                      'sku' => 'PRD-019', 'price' => 13499.00, 'stock_quantity' => 0,   'is_active' => true],
            ['name' => 'Kindle Paperwhite 16GB',                   'sku' => 'PRD-020', 'price' => 8299.00,  'stock_quantity' => 14,  'is_active' => true],
            ['name' => 'Razer DeathAdder V3 Gaming Mouse',         'sku' => 'PRD-021', 'price' => 3699.00,  'stock_quantity' => 26,  'is_active' => true],
            ['name' => 'SteelSeries Arctis Nova 1 Headset',        'sku' => 'PRD-022', 'price' => 2899.00,  'stock_quantity' => 30,  'is_active' => true],
            ['name' => 'Corsair MM300 Extended Mouse Pad',         'sku' => 'PRD-023', 'price' => 899.00,   'stock_quantity' => 120, 'is_active' => true],
            ['name' => 'Ugreen USB-C to USB-C Cable 2m',           'sku' => 'PRD-024', 'price' => 349.00,   'stock_quantity' => 240, 'is_active' => true],
            ['name' => 'Ugreen HDMI 2.1 Cable 2m',                 'sku' => 'PRD-025', 'price' => 499.00,   'stock_quantity' => 180, 'is_active' => true],
            ['name' => 'Spigen Rugged Armor iPhone 15 Case',       'sku' => 'PRD-026', 'price' => 799.00,   'stock_quantity' => 85,  'is_active' => true],
            ['name' => 'ESR Tempered Glass Screen Protector',      'sku' => 'PRD-027', 'price' => 299.00,   'stock_quantity' => 300, 'is_active' => true],
            ['name' => 'Bellroy Laptop Sleeve 14"',                'sku' => 'PRD-028', 'price' => 2650.00,  'stock_quantity' => 12,  'is_active' => true],
            ['name' => 'Xiaomi Mi Smart Band 8',                   'sku' => 'PRD-029', 'price' => 1899.00,  'stock_quantity' => 0,   'is_active' => false],
            ['name' => 'Seagate Expansion 2TB External HDD',       'sku' => 'PRD-030', 'price' => 3399.00,  'stock_quantity' => 37,  'is_active' => true],
            ['name' => 'Kingston Fury Beast 16GB DDR5 RAM',        'sku' => 'PRD-031', 'price' => 3899.00,  'stock_quantity' => 20,  'is_active' => true],
            ['name' => 'WD Black SN850X 1TB NVMe SSD',             'sku' => 'PRD-032', 'price' => 6199.00,  'stock_quantity' => 15,  'is_active' => true],
            ['name' => 'Elgato Stream Deck MK.2',                  'sku' => 'PRD-033', 'price' => 9499.00,  'stock_quantity' => 4,   'is_active' => true],
            ['name' => 'Blue Yeti USB Microphone',                 'sku' => 'PRD-034', 'price' => 7299.00,  'stock_quantity' => 7,   'is_active' => true],
            ['name' => 'Philips Hue White & Color Starter Kit',    'sku' => 'PRD-035', 'price' => 8999.00,  'stock_quantity' => 0,   'is_active' => false],
            ['name' => 'Google Chromecast with Google TV',         'sku' => 'PRD-036', 'price' => 3299.00,  'stock_quantity' => 21,  'is_active' => true],
            ['name' => 'Logitech MK270 Wireless Combo',            'sku' => 'PRD-037', 'price' => 1150.00,  'stock_quantity' => 64,  'is_active' => true],
            ['name' => 'Baseus 65W GaN Charger',                   'sku' => 'PRD-038', 'price' => 1599.00,  'stock_quantity' => 48,  'is_active' => true],
            ['name' => 'Nintendo Switch Pro Controller',           'sku' => 'PRD-039', 'price' => 4199.00,  'stock_quantity' => 10,  'is_active' => true],
            ['name' => 'PlayStation DualSense Wireless Controller', 'sku' => 'PRD-040', 'price' => 4599.00,  'stock_quantity' => 16,  'is_active' => true],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
