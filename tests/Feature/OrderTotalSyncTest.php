<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Order totals follow their items automatically, open invoices follow the
 * order total, and the order page picks up the new total without a reload.
 */
class OrderTotalSyncTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(): Order
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid().'@example.com']);

        return Order::create([
            'order_number' => 'ORD-SYNC-'.uniqid(),
            'customer_id' => $customer->id,
            'status' => 'pending',
            'total' => 0,
            'ordered_at' => now(),
        ]);
    }

    private function makeProduct(float $price): Product
    {
        return Product::create(['name' => 'P'.uniqid(), 'sku' => 'TST-SYNC-'.uniqid(), 'price' => $price, 'stock_quantity' => 10, 'is_active' => true]);
    }

    private function addItem(Order $order, float $unitPrice, int $quantity): OrderItem
    {
        return OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->makeProduct($unitPrice)->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ]);
    }

    private function makeInvoice(Order $order, InvoiceStatus $status): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'INV-SYNC-'.uniqid(),
            'order_id' => $order->id,
            'status' => $status,
            'amount' => $order->total,
            'issued_at' => now(),
        ]);
    }

    public function test_order_total_follows_item_create_update_and_delete(): void
    {
        $order = $this->makeOrder();

        $item = $this->addItem($order, 100, 2);
        $this->addItem($order, 50, 1);
        $this->assertEquals(250, $order->refresh()->total);

        $item->update(['quantity' => 3]);
        $this->assertEquals(350, $order->refresh()->total);

        $item->delete();
        $this->assertEquals(50, $order->refresh()->total);
    }

    public function test_open_invoice_amount_follows_order_total(): void
    {
        $order = $this->makeOrder();
        $invoice = $this->makeInvoice($order, InvoiceStatus::Unpaid);

        $this->addItem($order, 120, 2);

        $this->assertEquals(240, $invoice->refresh()->amount);
    }

    public function test_paid_invoice_amount_is_not_changed(): void
    {
        $order = $this->makeOrder();
        $this->addItem($order, 100, 1);
        $invoice = $this->makeInvoice($order->refresh(), InvoiceStatus::Paid);

        $this->addItem($order, 999, 1);

        $this->assertEquals(100, $invoice->refresh()->amount);
    }

    public function test_adding_an_item_refreshes_the_total_on_the_edit_page_without_reload(): void
    {
        $this->actingAs(User::factory()->create());
        $order = $this->makeOrder();
        $product = $this->makeProduct(75);

        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'product_id' => $product->id,
                'unit_price' => 75,
                'quantity' => 2,
            ])
            ->assertHasNoActionErrors()
            ->assertDispatched(ItemsRelationManager::ORDER_TOTAL_CHANGED_EVENT);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->tap(fn () => $this->addItem($order, 10, 1))
            ->dispatch(ItemsRelationManager::ORDER_TOTAL_CHANGED_EVENT)
            ->assertSchemaStateSet(['total' => '160.00']);
    }

    public function test_vat_inclusive_amount_is_split_into_subtotal_and_vat(): void
    {
        $this->assertSame(['subtotal' => '100.00', 'vat' => '14.00', 'total' => '114.00'], Invoice::splitVat('114.00'));
        $this->assertSame(['subtotal' => '87.72', 'vat' => '12.28', 'total' => '100.00'], Invoice::splitVat('100.00'));
    }
}
