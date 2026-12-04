<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Orders in a final status (shipped, cancelled) and invoices in a final
 * status (paid) are read-only: no edit, delete or item changes.
 */
class FinalStatusLockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function makeOrder(OrderStatus $status): Order
    {
        $customer = Customer::create(['name' => 'A', 'email' => uniqid().'@example.com']);

        return Order::create([
            'order_number' => 'ORD-LCK-'.uniqid(),
            'customer_id' => $customer->id,
            'status' => $status,
            'total' => 100,
            'ordered_at' => now(),
        ]);
    }

    private function makeInvoice(InvoiceStatus $status): Invoice
    {
        $order = $this->makeOrder(OrderStatus::Paid);

        return Invoice::create([
            'invoice_number' => 'INV-LCK-'.uniqid(),
            'order_id' => $order->id,
            'status' => $status,
            'amount' => $order->total,
            'issued_at' => now(),
        ]);
    }

    /**
     * @return array<string, array{OrderStatus}>
     */
    public static function finalOrderStatuses(): array
    {
        return [
            'shipped' => [OrderStatus::Shipped],
            'cancelled' => [OrderStatus::Cancelled],
        ];
    }

    #[DataProvider('finalOrderStatuses')]
    public function test_final_order_cannot_be_edited_or_deleted(OrderStatus $status): void
    {
        $order = $this->makeOrder($status);

        $this->assertFalse(auth()->user()->can('update', $order));
        $this->assertFalse(auth()->user()->can('delete', $order));

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])->assertForbidden();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden(EditAction::class);

        Livewire::test(ListOrders::class)
            ->assertActionHidden(TestAction::make(EditAction::class)->table($order));
    }

    public function test_pending_order_can_still_be_edited(): void
    {
        $order = $this->makeOrder(OrderStatus::Pending);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertOk()
            ->assertActionVisible(DeleteAction::class);
    }

    #[DataProvider('finalOrderStatuses')]
    public function test_final_order_items_are_read_only(OrderStatus $status): void
    {
        $order = $this->makeOrder($status);

        $relationManager = Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => EditOrder::class,
        ]);

        $this->assertTrue($relationManager->instance()->isReadOnly());
    }

    public function test_pending_order_items_are_editable(): void
    {
        $relationManager = Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $this->makeOrder(OrderStatus::Pending),
            'pageClass' => EditOrder::class,
        ]);

        $this->assertFalse($relationManager->instance()->isReadOnly());
    }

    public function test_bulk_delete_skips_final_orders(): void
    {
        $pending = $this->makeOrder(OrderStatus::Pending);
        $shipped = $this->makeOrder(OrderStatus::Shipped);

        Livewire::test(ListOrders::class)
            ->selectTableRecords([$pending, $shipped])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertModelMissing($pending);
        $this->assertModelExists($shipped);
    }

    public function test_paid_invoice_cannot_be_edited_or_deleted(): void
    {
        $invoice = $this->makeInvoice(InvoiceStatus::Paid);

        $this->assertFalse(auth()->user()->can('update', $invoice));
        $this->assertFalse(auth()->user()->can('delete', $invoice));

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])->assertForbidden();

        Livewire::test(ListInvoices::class)
            ->assertActionHidden(TestAction::make(EditAction::class)->table($invoice));
    }

    public function test_bulk_delete_skips_paid_invoices(): void
    {
        $unpaid = $this->makeInvoice(InvoiceStatus::Unpaid);
        $paid = $this->makeInvoice(InvoiceStatus::Paid);

        Livewire::test(ListInvoices::class)
            ->selectTableRecords([$unpaid, $paid])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertModelMissing($unpaid);
        $this->assertModelExists($paid);
    }

    /**
     * @return array<string, array{InvoiceStatus}>
     */
    public static function openInvoiceStatuses(): array
    {
        return [
            'unpaid' => [InvoiceStatus::Unpaid],
            'overdue' => [InvoiceStatus::Overdue],
        ];
    }

    #[DataProvider('openInvoiceStatuses')]
    public function test_open_invoice_can_still_be_edited(InvoiceStatus $status): void
    {
        $invoice = $this->makeInvoice($status);

        Livewire::test(EditInvoice::class, ['record' => $invoice->getRouteKey()])
            ->assertOk()
            ->assertActionVisible(DeleteAction::class);
    }
}
