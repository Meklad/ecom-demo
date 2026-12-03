<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Order;
use App\Models\Invoice;
use App\Models\Customer;
use App\Enums\InvoiceStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Integration tests for the Invoice model.
 *
 * Coverage: mass assignment, unique invoice_number constraint,
 * one-invoice-per-order rule, InvoiceStatus enum cast, decimal
 * amount formatting, belongsTo order direction, markAsPaid()
 * helper.
 */
class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper: create an order and an invoice in one call.
     */
    private function makeInvoice(string $number = 'INV-IT-0001'): Invoice
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid() . '@example.com']);
        $order = Order::create([
            'order_number' => 'ORD-IT-' . uniqid(),
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total' => 100,
            'ordered_at' => now(),
        ]);

        return Invoice::create([
            'invoice_number' => $number,
            'order_id' => $order->id,
            'status' => 'unpaid',
            'amount' => $order->total,
            'issued_at' => now(),
        ]);
    }

    /**
     * An invoice can be created via create() with its fillable
     * fields and persists to the database.
     */
    public function test_invoice_can_be_mass_assigned(): void
    {
        $invoice = $this->makeInvoice('INV-IT-0010');

        $this->assertDatabaseHas('invoices', [
            'invoice_number' => 'INV-IT-0010',
            'status' => 'unpaid',
        ]);
        $this->assertEquals('INV-IT-0010', $invoice->invoice_number);
    }

    /**
     * Invoice numbers are unique at the DB level.
     */
    public function test_invoice_number_is_unique(): void
    {
        $this->makeInvoice('INV-IT-DUP');

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $this->makeInvoice('INV-IT-DUP');
    }

    /**
     * One order can have only one invoice (unique order_id).
     */
    public function test_order_can_have_only_one_invoice(): void
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid() . '@example.com']);
        $order = Order::create([
            'order_number' => 'ORD-IT-ONE', 'customer_id' => $customer->id,
            'status' => 'pending', 'total' => 100, 'ordered_at' => now(),
        ]);

        Invoice::create(['invoice_number' => 'INV-IT-A', 'order_id' => $order->id, 'status' => 'unpaid', 'amount' => 100, 'issued_at' => now()]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        Invoice::create(['invoice_number' => 'INV-IT-B', 'order_id' => $order->id, 'status' => 'unpaid', 'amount' => 100, 'issued_at' => now()]);
    }

    /**
     * The status string written to the DB is cast back to an
     * InvoiceStatus backed enum when reading the model.
     */
    public function test_invoice_status_is_cast_to_enum(): void
    {
        $invoice = $this->makeInvoice();

        $this->assertInstanceOf(InvoiceStatus::class, $invoice->status);
        $this->assertSame('unpaid', $invoice->status->value);
        $this->assertSame('Unpaid', $invoice->status->label());
    }

    /**
     * The amount column comes back as a 2-decimal string.
     */
    public function test_amount_is_decimal_formatted(): void
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid() . '@example.com']);
        $order = Order::create([
            'order_number' => 'ORD-IT-DEC', 'customer_id' => $customer->id,
            'status' => 'pending', 'total' => 1234.5, 'ordered_at' => now(),
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-IT-DEC',
            'order_id' => $order->id,
            'status' => 'unpaid',
            'amount' => $order->total,
            'issued_at' => now(),
        ]);

        $this->assertSame(1234.50, $invoice->refresh()->amount);
    }

    /**
     * Invoice belongsTo Order, and the order's hasOne invoice
     * resolves back to the same row.
     */
    public function test_invoice_belongs_to_order(): void
    {
        $invoice = $this->makeInvoice();

        $this->assertEquals($invoice->order_id, $invoice->order->id);
        $this->assertEquals($invoice->id, $invoice->order->invoice->id);
    }

    /**
     * markAsPaid() switches the status to Paid and stamps
     * paid_at with the current timestamp.
     */
    public function test_mark_as_paid_sets_status_and_timestamp(): void
    {
        $invoice = $this->makeInvoice();
        $this->assertNull($invoice->paid_at);

        $invoice->markAsPaid();

        $fresh = $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $fresh->status);
        $this->assertNotNull($fresh->paid_at);
        $this->assertTrue($fresh->paid_at->isToday());
    }

    /**
     * An already-paid invoice stays consistent when markAsPaid()
     * is called again — status remains Paid, paid_at refreshed.
     */
    public function test_mark_as_paid_is_idempotent(): void
    {
        $invoice = $this->makeInvoice();
        $invoice->markAsPaid();
        $firstStamp = $invoice->refresh()->paid_at;

        $invoice->markAsPaid();

        $fresh = $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $fresh->status);
        $this->assertNotNull($fresh->paid_at);
        $this->assertTrue($fresh->paid_at->equalTo($firstStamp) || $fresh->paid_at->greaterThanOrEqualTo($firstStamp));
    }
}
