<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $invoices = [
            [
                'order_number'   => 'ORD-2026-0001',
                'invoice_number' => 'INV-2026-0001',
                'status'         => 'paid',
                'issued_at'      => now()->subDays(5),
                'paid_at'        => now()->subDays(4),
            ],
            [
                'order_number'   => 'ORD-2026-0002',
                'invoice_number' => 'INV-2026-0002',
                'status'         => 'unpaid',
                'issued_at'      => now()->subDays(2),
                'paid_at'        => null,
            ],
        ];

        foreach ($invoices as $data) {
            $order = Order::where('order_number', $data['order_number'])->first();

            Invoice::create([
                'invoice_number' => $data['invoice_number'],
                'order_id'       => $order->id,
                'status'         => $data['status'],
                'amount'         => $order->total,
                'issued_at'      => $data['issued_at'],
                'paid_at'        => $data['paid_at'],
            ]);
        }
    }
}
