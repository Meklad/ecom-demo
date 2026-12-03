<?php

namespace App\Observers;

use App\Models\OrderItem;

/**
 * Keeps the parent order's total in sync whenever an item
 * is created, updated, or deleted.
 */
class OrderItemObserver
{
    public function saved(OrderItem $item): void
    {
        $item->order->recalculateTotal();
    }

    public function updated(OrderItem $item): void
    {
        $item->order->recalculateTotal();
    }

    public function deleted(OrderItem $item): void
    {
        $item->order->recalculateTotal();
    }
}