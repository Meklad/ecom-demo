<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Integration tests for the Customer model.
 *
 * Coverage: mass assignment, unique email constraint,
 * hasMany orders relationship, nullable phone.
 */
class CustomerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A customer can be created via create() with its fillable
     * fields and persists to the database.
     */
    public function test_customer_can_be_mass_assigned(): void
    {
        $customer = Customer::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '+201000000000',
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        $this->assertEquals('Test User', $customer->name);
    }

    /**
     * Customer emails are unique at the DB level.
     */
    public function test_customer_email_is_unique(): void
    {
        Customer::create(['name' => 'A', 'email' => 'dup@example.com']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        Customer::create(['name' => 'B', 'email' => 'dup@example.com']);
    }

    /**
     * A customer hasMany orders; the order's customer_id
     * points back to the customer (belongsTo direction).
     */
    public function test_customer_has_many_orders(): void
    {
        $customer = Customer::create(['name' => 'A', 'email' => 'orders@example.com']);

        $order = Order::create([
            'order_number' => 'ORD-CT-0001',
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total' => 100,
            'ordered_at' => now(),
        ]);

        // hasMany: customer -> orders
        $this->assertCount(1, $customer->orders);
        $this->assertTrue($customer->orders->contains($order));

        // belongsTo: order -> customer
        $this->assertEquals($customer->id, $order->customer->id);
    }

    /**
     * Phone is optional: creating a customer without it works
     * and stores NULL.
     */
    public function test_customer_phone_is_nullable(): void
    {
        $customer = Customer::create(['name' => 'A', 'email' => 'nophone@example.com']);

        $this->assertNull($customer->phone);
        $this->assertDatabaseHas('customers', ['email' => 'nophone@example.com', 'phone' => null]);
    }
}
