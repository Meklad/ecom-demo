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
        $products = [
            ['name' => 'Wireless Mouse',      'sku' => 'PRD-001', 'price' => 350.00,  'stock_quantity' => 50, 'is_active' => true],
            ['name' => 'Mechanical Keyboard', 'sku' => 'PRD-002', 'price' => 1200.00, 'stock_quantity' => 30, 'is_active' => true],
            ['name' => 'USB-C Hub',           'sku' => 'PRD-003', 'price' => 480.00,  'stock_quantity' => 25, 'is_active' => true],
            ['name' => 'Laptop Stand',        'sku' => 'PRD-004', 'price' => 275.50,  'stock_quantity' => 40, 'is_active' => true],
            ['name' => 'HD Webcam',           'sku' => 'PRD-005', 'price' => 900.00,  'stock_quantity' => 0,  'is_active' => false],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
