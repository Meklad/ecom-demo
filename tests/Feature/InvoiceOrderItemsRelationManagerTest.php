<?php

namespace Tests\Feature;

use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\OrderItemsRelationManager;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The invoice "Order Items" relation manager lists exactly the items of
 * the invoiced order, and never allows changing them.
 */
class InvoiceOrderItemsRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper: create an order with one item per given quantity, plus its invoice.
     *
     * @param  list<int>  $quantities
     * @return array{Invoice, list<OrderItem>}
     */
    private function makeInvoicedOrder(array $quantities): array
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid().'@example.com']);
        $order = Order::create([
            'order_number' => 'ORD-RM-'.uniqid(),
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total' => 0,
            'ordered_at' => now(),
        ]);

        $items = [];

        foreach ($quantities as $quantity) {
            $product = Product::create(['name' => 'P'.uniqid(), 'sku' => 'TST-RM-'.uniqid(), 'price' => 50, 'stock_quantity' => 10, 'is_active' => true]);

            $items[] = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
            ]);
        }

        $order->recalculateTotal();

        $invoice = Invoice::create([
            'invoice_number' => 'INV-RM-'.uniqid(),
            'order_id' => $order->id,
            'status' => 'unpaid',
            'amount' => $order->total,
            'issued_at' => now(),
        ]);

        return [$invoice, $items];
    }

    public function test_it_lists_only_the_items_of_the_invoiced_order(): void
    {
        $this->actingAs(User::factory()->create());

        [$invoice, $items] = $this->makeInvoicedOrder([1, 3]);
        [, $otherItems] = $this->makeInvoicedOrder([2]);

        $relationManager = Livewire::test(OrderItemsRelationManager::class, [
            'ownerRecord' => $invoice,
            'pageClass' => ViewInvoice::class,
        ]);

        $relationManager
            ->assertOk()
            ->assertCanSeeTableRecords($items)
            ->assertCanNotSeeTableRecords($otherItems)
            ->assertCountTableRecords(2);

        $this->assertTrue($relationManager->instance()->isReadOnly());
    }
}
