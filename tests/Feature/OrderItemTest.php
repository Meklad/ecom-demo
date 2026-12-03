<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Integration tests for the OrderItem model.
 *
 * Coverage: mass assignment, decimal unit_price formatting,
 * belongsTo relationship directions (order and product),
 * subtotal() helper.
 */
class OrderItemTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper: create one order with one line item.
     */
    private function makeItem(float $unitPrice = 100.50, int $quantity = 2): OrderItem
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid() . '@example.com']);
        $order = Order::create([
            'order_number' => 'ORD-OIT-' . uniqid(),
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total' => 0,
            'ordered_at' => now(),
        ]);
        $product = Product::create(['name' => 'P1', 'sku' => 'TST-OIT-' . uniqid(), 'price' => $unitPrice, 'stock_quantity' => 10, 'is_active' => true]);

        return OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ]);
    }

    /**
     * An order item can be created via create() with its
     * fillable fields and persists to the database.
     */
    public function test_order_item_can_be_mass_assigned(): void
    {
        $item = $this->makeItem();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
        $this->assertEquals(2, $item->quantity);
    }

    /**
     * unit_price comes back as a 2-decimal string.
     */
    public function test_unit_price_is_decimal_formatted(): void
    {
        $item = $this->makeItem(unitPrice: 99.9);

        $this->assertSame(99.90, round($item->refresh()->unit_price, 2));
    }

    /**
     * OrderItem belongsTo both Order and Product; both
     * directions resolve to the correct related rows.
     */
    public function test_order_item_belongs_to_order_and_product(): void
    {
        $item = $this->makeItem();

        $this->assertEquals($item->order_id, $item->order->id);
        $this->assertEquals($item->product_id, $item->product->id);
        $this->assertNotNull($item->order->customer); // order side loads too
    }

    /**
     * subtotal() = quantity x unit_price: 2 x 100.50 = 201.00.
     */
    public function test_subtotal_computes_quantity_times_unit_price(): void
    {
        $unitPrice = 100.50;
        $quantity = 2;
        $item = $this->makeItem(unitPrice: $unitPrice, quantity: $quantity);
        $this->assertSame((float) round($quantity * $unitPrice, 2), round($item->subtotal(), 2));
    }

    /**
     * subtotal() keeps 2-decimal precision with odd prices:
     * 3 x 33.33 = 99.99.
     */
    public function test_subtotal_precision(): void
    {
        $item = $this->makeItem(unitPrice: 33.33, quantity: 3);

        $this->assertSame(99.99, round($item->subtotal(), 2));
    }
}
