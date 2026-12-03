<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Integration tests for the Product model.
 *
 * Coverage: mass assignment, unique sku constraint, decimal
 * price formatting, boolean cast, isAvailable() helper,
 * restrict-on-delete when referenced by order items.
 */
class ProductTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A product can be created via create() with its fillable
     * fields and persists to the database.
     */
    public function test_product_can_be_mass_assigned(): void
    {
        $product = Product::create([
            'name' => 'Mouse',
            'sku' => 'TST-001',
            'price' => 350,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('products', ['sku' => 'TST-001', 'name' => 'Mouse']);
        $this->assertEquals('Mouse', $product->name);
    }

    /**
     * Product SKUs are unique at the DB level.
     */
    public function test_product_sku_is_unique(): void
    {
        Product::create(['name' => 'A', 'sku' => 'TST-DUP', 'price' => 10, 'stock_quantity' => 1, 'is_active' => true]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        Product::create(['name' => 'B', 'sku' => 'TST-DUP', 'price' => 20, 'stock_quantity' => 2, 'is_active' => true]);
    }

    /**
     * Price is cast to a 2-decimal string and is_active to a
     * real boolean, regardless of how they were written.
     */
    public function test_product_casts_price_and_boolean(): void
    {
        $product = Product::create([
            'name' => 'Keyboard',
            'sku' => 'TST-002',
            'price' => 350,
            'stock_quantity' => 10,
            'is_active' => 1,
        ]);

        $this->assertSame('350.00', (string) $product->refresh()->price);
        $this->assertTrue($product->is_active);
        $this->assertIsInt($product->stock_quantity);
    }

    /**
     * isAvailable() is true only when the product is active
     * AND has at least the requested quantity in stock.
     */
    public function test_product_is_available_logic(): void
    {
        $available = Product::create(['name' => 'Hub', 'sku' => 'TST-003', 'price' => 100, 'stock_quantity' => 5, 'is_active' => true]);
        $outOfStock = Product::create(['name' => 'Webcam', 'sku' => 'TST-004', 'price' => 100, 'stock_quantity' => 0, 'is_active' => true]);
        $inactive = Product::create(['name' => 'Stand', 'sku' => 'TST-005', 'price' => 100, 'stock_quantity' => 50, 'is_active' => false]);

        $this->assertTrue($available->isAvailable());
        $this->assertTrue($available->isAvailable(5));
        $this->assertFalse($available->isAvailable(6));
        $this->assertFalse($outOfStock->isAvailable());
        $this->assertFalse($inactive->isAvailable());
    }

    /**
     * Deleting a product referenced by order items is blocked
     * at the DB level (restrictOnDelete on order_items).
     */
    public function test_product_with_order_items_cannot_be_deleted(): void
    {
        $product = Product::create(['name' => 'Stand', 'sku' => 'TST-006', 'price' => 100, 'stock_quantity' => 1, 'is_active' => true]);
        $customer = Customer::create(['name' => 'A', 'email' => 'restrict@example.com']);
        $order = Order::create([
            'order_number' => 'ORD-PT-0001', 'customer_id' => $customer->id,
            'status' => 'pending', 'total' => 0, 'ordered_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 100,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        $product->delete();
    }

    /**
     * A product NOT referenced by any order item can be deleted.
     */
    public function test_unreferenced_product_can_be_deleted(): void
    {
        $product = Product::create(['name' => 'Free', 'sku' => 'TST-007', 'price' => 50, 'stock_quantity' => 1, 'is_active' => true]);

        $product->delete();

        $this->assertDatabaseMissing('products', ['sku' => 'TST-007']);
    }
}
