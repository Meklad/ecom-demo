<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Product
 *
 * Represents a sellable item in the catalog. Prices are stored
 * as decimal strings (10,2) — never use floats for money.
 * Inactive or out-of-stock products remain in the catalog but
 * are excluded from new orders by the API validation layer.
 *
 * @property int      $id
 * @property string   $name
 * @property string   $sku             Unique stock keeping unit, e.g. "PRD-001"
 * @property string   $price           Decimal(10,2) unit price
 * @property int      $stock_quantity  Current stock on hand
 * @property bool     $is_active       Whether the product can be ordered
 */
class Product extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'sku',
        'price',
        'stock_quantity',
        'is_active',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get all order items referencing this product.
     *
     * Used to check sales history; deleting a product with
     * items is blocked at the DB level (restrictOnDelete).
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Determine whether the product can be ordered right now.
     *
     * @param int $qty Requested quantity
     * @return bool
     */
    public function isAvailable(int $qty = 1): bool
    {
        return $this->is_active && $this->stock_quantity >= $qty;
    }
}