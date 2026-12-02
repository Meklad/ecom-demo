<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $orders = [
            [
                'order_number' => 'ORD-2026-0001',
                'customer_email' => 'ahmed@example.com',
                'status' => 'paid',
                'ordered_at' => now()->subDays(5),
                'items' => [
                    ['sku' => 'PRD-001', 'quantity' => 2],
                    ['sku' => 'PRD-003', 'quantity' => 1],
                ],
            ],
            [
                'order_number' => 'ORD-2026-0002',
                'customer_email' => 'sara@example.com',
                'status' => 'pending',
                'ordered_at' => now()->subDays(2),
                'items' => [
                    ['sku' => 'PRD-002', 'quantity' => 1],
                ],
            ],
            [
                'order_number' => 'ORD-2026-0003',
                'customer_email' => 'omar@example.com',
                'status' => 'shipped',
                'ordered_at' => now()->subDay(),
                'items' => [
                    ['sku' => 'PRD-004', 'quantity' => 3],
                ],
            ],
        ];

        foreach ($orders as $data) {
            $customer = Customer::where('email', $data['customer_email'])->first();

            $order = Order::create([
                'order_number' => $data['order_number'],
                'customer_id'  => $customer->id,
                'status'       => $data['status'],
                'ordered_at'   => $data['ordered_at'],
                'total'        => 0
            ]);

            $total = 0;

            foreach ($data['items'] as $item) {
                $product = Product::where('sku', $item['sku'])->first();

                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'unit_price' => $product->price,
                ]);

                $total += $product->price * $item['quantity'];
            }

            $order->update(['total' => $total]);
        }
    }
}
