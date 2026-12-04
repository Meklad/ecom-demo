<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

class OrderSeeder extends Seeder
{
    /**
     * Total number of orders to generate.
     */
    private const int ORDER_COUNT = 150;

    /**
     * How far back (in days) order history should go.
     */
    private const int HISTORY_DAYS = 180;

    /**
     * Fixed seed so every `migrate:fresh --seed` produces the same dataset.
     */
    private const int RANDOM_SEED = 2026;

    /**
     * Share of orders per status, in percent. Only ~30% of orders reach
     * paid/shipped; the rest are still pending or were cancelled.
     *
     * @var array<string, int>
     */
    private const array STATUS_SHARES = [
        'shipped' => 17,
        'paid' => 13,
        'pending' => 47,
        'cancelled' => 23,
    ];

    private Randomizer $randomizer;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->randomizer = new Randomizer(new Mt19937(self::RANDOM_SEED));

        $customers = Customer::all();
        $products = Product::where('is_active', true)->get();

        $orderDates = collect(range(1, self::ORDER_COUNT))
            ->map(fn (): Carbon => $this->randomOrderDate())
            ->sort()
            ->values();

        $statuses = $this->statusPool(self::ORDER_COUNT);

        foreach ($orderDates as $index => $orderedAt) {
            $this->createOrder(
                orderNumber: sprintf('ORD-%d-%04d', $orderedAt->year, $index + 1),
                customer: $this->pickCustomer($customers),
                status: $statuses[$index],
                orderedAt: $orderedAt,
                products: $products,
            );
        }
    }

    /**
     * Create an order with its items and computed total.
     *
     * @param  Collection<int, Product>  $products
     */
    private function createOrder(string $orderNumber, Customer $customer, OrderStatus $status, Carbon $orderedAt, Collection $products): void
    {
        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_id' => $customer->id,
            'status' => $status,
            'ordered_at' => $orderedAt,
            'total' => 0,
        ]);

        $itemCount = $this->weightedPick([1 => 45, 2 => 30, 3 => 17, 4 => 8]);
        $total = 0;

        foreach ($this->randomizer->pickArrayKeys($products->all(), $itemCount) as $productKey) {
            $product = $products[$productKey];
            $quantity = $this->weightedPick([1 => 70, 2 => 22, 3 => 8]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
            ]);

            $total += $product->price * $quantity;
        }

        $order->update(['total' => $total]);
    }

    /**
     * Random timestamp within the history window, skewed towards recent days
     * and limited to realistic shopping hours.
     */
    private function randomOrderDate(): Carbon
    {
        $daysAgo = (int) floor(self::HISTORY_DAYS * ($this->randomizer->nextFloat() ** 1.6));

        $orderedAt = now()
            ->subDays($daysAgo)
            ->setTime($this->randomizer->getInt(8, 23), $this->randomizer->getInt(0, 59), $this->randomizer->getInt(0, 59));

        return $orderedAt->isFuture()
            ? now()->subMinutes($this->randomizer->getInt(5, 240))
            : $orderedAt;
    }

    /**
     * Pick a customer, favouring the first third of the list as repeat buyers.
     *
     * @param  Collection<int, Customer>  $customers
     */
    private function pickCustomer(Collection $customers): Customer
    {
        $loyalCount = intdiv($customers->count(), 3);

        if ($this->randomizer->getInt(1, 100) <= 45) {
            return $customers[$this->randomizer->getInt(0, $loyalCount - 1)];
        }

        return $customers[$this->randomizer->getInt(0, $customers->count() - 1)];
    }

    /**
     * Build a shuffled list of statuses matching STATUS_SHARES exactly,
     * with any rounding remainder going to pending.
     *
     * @return list<OrderStatus>
     */
    private function statusPool(int $orderCount): array
    {
        $pool = [];

        foreach (self::STATUS_SHARES as $status => $share) {
            $count = intdiv($orderCount * $share, 100);
            array_push($pool, ...array_fill(0, $count, OrderStatus::from($status)));
        }

        array_push($pool, ...array_fill(0, $orderCount - count($pool), OrderStatus::Pending));

        return $this->randomizer->shuffleArray($pool);
    }

    /**
     * Pick a key from the given array using its values as relative weights.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, int>  $weights
     * @return TKey
     */
    private function weightedPick(array $weights): int|string
    {
        $roll = $this->randomizer->getInt(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }
}
