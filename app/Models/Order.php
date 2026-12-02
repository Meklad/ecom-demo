<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Enums\OrderStatus;

/**
 * Class Order
 *
 * Represents a customer order. Totals are always derived from
 * the related order items (see recalculateTotal()), never set
 * directly by user input. The status column is a plain string
 * in the DB, cast to the OrderStatus backed enum here.
 *
 * @property int          $id
 * @property string       $order_number Unique, e.g. "ORD-2026-0001"
 * @property int          $customer_id
 * @property OrderStatus  $status
 * @property string       $total        Decimal(10,2), recalculated from items
 * @property \Carbon\Carbon|null $ordered_at
 */
class Order extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'customer_id',
        'status',
        'total',
        'ordered_at',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => OrderStatus::class,
        'ordered_at' => 'datetime',
    ];

    /**
     * Get the customer who placed this order.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the line items belonging to this order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the invoice issued for this order (1:1).
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Recalculate the order total from its items and persist it.
     *
     * Called after items are created or modified; keeps the
     * denormalized "total" column consistent with the items.
     */
    public function recalculateTotal(): void
    {
        $this->update([
            'total' => $this->items()->get()->sum(
                fn (OrderItem $item) => $item->quantity * $item->unit_price
            ),
        ]);
    }
}