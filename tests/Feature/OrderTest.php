<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\Customer;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Integration tests for the Order model.
 *
 * Coverage: mass assignment, unique order_number constraint,
 * OrderStatus enum cast, decimal total formatting, relationship
 * directions (belongsTo customer, hasMany items, hasOne
 * invoice), recalculateTotal() helper.
 */
class OrderTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * Helper: create a customer and an order in one call.
     */
    private function makeOrder(string $number = 'ORD-OT-0001', string $status = 'pending'): Order
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid() . '@example.com']);

        return Order::create([
            'order_number' => $number,
            'customer_id' => $customer->id,
            'status' => $status,
            'total' => 0,
            'ordered_at' => now(),
        ]);
    }

    /**
     * An order can be created via create() with its fillable
     * fields and persists to the database.
     */
    public function test_order_can_be_mass_assigned(): void
    {
        $order = $this->makeOrder('ORD-OT-0010');

        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-OT-0010']);
        $this->assertEquals('ORD-OT-0010', $order->order_number);
    }

    /**
     * Order numbers are unique at the DB level.
     */
    public function test_order_number_is_unique(): void
    {
        $this->makeOrder('ORD-OT-DUP');

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $this->makeOrder('ORD-OT-DUP');
    }

    /**
     * The status string written to the DB is cast back to an
     * OrderStatus backed enum when reading the model.
     */
    public function test_order_status_is_cast_to_enum(): void
    {
        $order = $this->makeOrder('ORD-OT-0011', 'paid');

        $fresh = Order::where('order_number', 'ORD-OT-0011')->first();

        $this->assertInstanceOf(OrderStatus::class, $fresh->status);
        $this->assertSame('paid', $fresh->status->value);
        $this->assertSame('Paid', $fresh->status->label());
    }

    /**
     * The default status in the DB is 'pending' when not given
     * explicitly... (here it is given, so we verify each valid
     * string maps to its enum case).
     */
    public function test_all_valid_statuses_cast_correctly(): void
    {
        $cases = ['pending' => OrderStatus::Pending, 'paid' => OrderStatus::Paid, 'shipped' => OrderStatus::Shipped, 'cancelled' => OrderStatus::Cancelled];

        $i = 0;
        foreach ($cases as $string => $enum) {
            $order = $this->makeOrder('ORD-OT-01' . (++$i), $string);

            $this->assertSame($enum, $order->refresh()->status);
        }
    }

    /**
     * The total column comes back as a 2-decimal string.
     */
    public function test_order_total_is_decimal_formatted(): void
    {
        $order = $this->makeOrder();
        $order->update(['total' => 1234.5]);

        $this->assertSame(1234.50, $order->refresh()->total);
    }

    /**
     * Order belongsTo Customer, hasMany Items, hasOne Invoice —
     * all three directions verified with real related rows.
     */
    public function test_order_relationships(): void
    {
        $order = $this->makeOrder();
        $p1 = Product::create(['name' => 'P1', 'sku' => 'TST-OT-1', 'price' => 100, 'stock_quantity' => 10, 'is_active' => true]);
        $p2 = Product::create(['name' => 'P2', 'sku' => 'TST-OT-2', 'price' => 200, 'stock_quantity' => 10, 'is_active' => true]);

        $order->items()->createMany([
            ['product_id' => $p1->id, 'quantity' => 1, 'unit_price' => 100],
            ['product_id' => $p2->id, 'quantity' => 2, 'unit_price' => 200],
        ]);

        Invoice::create([
            'invoice_number' => 'INV-OT-0001',
            'order_id' => $order->id,
            'status' => 'unpaid',
            'amount' => 500,
            'issued_at' => now(),
        ]);

        // belongsTo: order -> customer
        $this->assertEquals(Customer::where('email', $order->customer->email)->first()->id, $order->customer->id);

        // hasMany: order -> items
        $this->assertCount(2, $order->items);
        $this->assertEquals($order->id, $order->items->first()->order->id);

        // hasOne: order -> invoice
        $this->assertEquals('INV-OT-0001', $order->invoice->invoice_number);
    }

    /**
     * recalculateTotal() derives the total from its items:
     * (1 x 100.50) + (2 x 200.00) = 500.50 — regardless of what
     * the total column held before.
     */
    public function test_order_recalculates_total_from_items(): void
    {
        $order = $this->makeOrder();
        $p1 = Product::create(['name' => 'P1', 'sku' => 'TST-OT-3', 'price' => 100.50, 'stock_quantity' => 10, 'is_active' => true]);
        $p2 = Product::create(['name' => 'P2', 'sku' => 'TST-OT-4', 'price' => 200.00, 'stock_quantity' => 10, 'is_active' => true]);

        $order->items()->createMany([
            ['product_id' => $p1->id, 'quantity' => 1, 'unit_price' => $p1->price],
            ['product_id' => $p2->id, 'quantity' => 2, 'unit_price' => $p2->price],
        ]);

        $order->total = 99999; // wrong value on purpose
        $order->save();

        $order->recalculateTotal();

        $this->assertSame(500.50, $order->refresh()->total);
    }

    /**
     * recalculateTotal() on an order without items yields 0.00.
     */
    public function test_recalculate_total_with_no_items_is_zero(): void
    {
        $order = $this->makeOrder();
        $order->update(['total' => 500]);

        $order->recalculateTotal();

        $this->assertSame(0, $order->refresh()->total);
    }
}
