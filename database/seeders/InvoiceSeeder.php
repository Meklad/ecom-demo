<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Database\Seeder;
use Random\Engine\Mt19937;
use Random\Randomizer;

class InvoiceSeeder extends Seeder
{
    /**
     * Days after issue before an unpaid invoice is considered overdue.
     */
    private const int PAYMENT_TERM_DAYS = 14;

    /**
     * Percentage of shipped orders that were prepaid. The rest were shipped
     * cash-on-delivery and their invoice is still open. Tuned so that roughly
     * 30% of all invoices end up paid.
     */
    private const int SHIPPED_PREPAID_SHARE = 65;

    /**
     * Fixed seed so every `migrate:fresh --seed` produces the same dataset.
     */
    private const int RANDOM_SEED = 2026;

    /**
     * Run the database seeds.
     *
     * Every non-cancelled order gets an invoice. Paid orders and prepaid
     * shipped orders have paid invoices; pending and cash-on-delivery
     * orders have unpaid invoices that become overdue once the payment
     * term has passed.
     */
    public function run(): void
    {
        $orders = Order::where('status', '!=', OrderStatus::Cancelled)
            ->orderBy('ordered_at')
            ->get();

        $prepaidShippedOrderIds = $this->pickPrepaidShippedOrderIds($orders->where('status', OrderStatus::Shipped)->pluck('id')->all());

        foreach ($orders as $index => $order) {
            $issuedAt = $order->ordered_at->copy()->addMinutes(5 + ($order->id * 7) % 55)->min(now());
            $isPaid = $order->status === OrderStatus::Paid || in_array($order->id, $prepaidShippedOrderIds, true);

            Invoice::create([
                'invoice_number' => sprintf('INV-%d-%04d', $issuedAt->year, $index + 1),
                'order_id' => $order->id,
                'status' => match (true) {
                    $isPaid => InvoiceStatus::Paid,
                    $issuedAt->diffInDays(now()) > self::PAYMENT_TERM_DAYS => InvoiceStatus::Overdue,
                    default => InvoiceStatus::Unpaid,
                },
                'amount' => $order->total,
                'issued_at' => $issuedAt,
                'paid_at' => $isPaid ? $issuedAt->copy()->addHours(($order->id * 13) % 72)->min(now()) : null,
            ]);
        }
    }

    /**
     * Pick which shipped orders were prepaid.
     *
     * @param  list<int>  $shippedOrderIds
     * @return list<int>
     */
    private function pickPrepaidShippedOrderIds(array $shippedOrderIds): array
    {
        $prepaidCount = (int) round(count($shippedOrderIds) * self::SHIPPED_PREPAID_SHARE / 100);
        $shuffledIds = (new Randomizer(new Mt19937(self::RANDOM_SEED)))->shuffleArray($shippedOrderIds);

        return array_slice($shuffledIds, 0, $prepaidCount);
    }
}
