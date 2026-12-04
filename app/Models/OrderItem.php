<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class OrderItem
 *
 * A single line item within an order. Stores a snapshot of the
 * product price at order time (unit_price) so later price
 * changes in the catalog do not alter historical orders.
 * The subtotal is computed on the fly, not stored.
 *
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property int $quantity
 * @property string $unit_price Decimal(10,2) price snapshot
 */
class OrderItem extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'unit_price',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'unit_price' => 'decimal:2',
    ];

    /**
     * Keep the parent order total (and its open invoice amount) in sync
     * whenever a line item is added, changed or removed.
     */
    protected static function booted(): void
    {
        static::saved(fn (OrderItem $item) => $item->order->recalculateTotal());
        static::deleted(fn (OrderItem $item) => $item->order->recalculateTotal());
    }

    /**
     * Get the order this line item belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the product referenced by this line item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Compute the line subtotal (quantity x unit price).
     *
     * @return string Decimal string with 2 places
     */
    public function subtotal(): string
    {
        return bcmul((string) $this->quantity, $this->unit_price, 2);
    }
}
