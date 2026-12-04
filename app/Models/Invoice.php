<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Invoice
 *
 * The billing document for an order (1:1 — one order has at
 * most one invoice). The amount is copied from the order total
 * at issue time. Marking an invoice paid sets paid_at; a
 * scheduled job (or n8n workflow) can flip overdue unpaid
 * invoices based on issued_at.
 *
 * @property int $id
 * @property string $invoice_number Unique, e.g. "INV-2026-0001"
 * @property int $order_id
 * @property InvoiceStatus $status
 * @property string $amount Decimal(10,2), copied from order total
 * @property Carbon|null $issued_at
 * @property Carbon|null $paid_at Null until the invoice is paid
 */
class Invoice extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'invoice_number',
        'order_id',
        'status',
        'amount',
        'issued_at',
        'paid_at',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => InvoiceStatus::class,
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * Get the order this invoice was issued for.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Egyptian VAT rate. Catalog prices, order totals and invoice
     * amounts are VAT-inclusive; the rate is only used to break a
     * gross amount down into its net and tax parts.
     */
    public const string VAT_RATE = '0.14';

    /**
     * Split a VAT-inclusive amount into its net subtotal and VAT parts.
     *
     * @return array{subtotal: string, vat: string, total: string}
     */
    public static function splitVat(string $grossAmount): array
    {
        $subtotal = number_format((float) bcdiv($grossAmount, bcadd('1', self::VAT_RATE, 4), 4), 2, '.', '');

        return [
            'subtotal' => $subtotal,
            'vat' => bcsub($grossAmount, $subtotal, 2),
            'total' => bcadd($grossAmount, '0', 2),
        ];
    }

    /**
     * Get the line items of the invoiced order.
     *
     * Matches order_items.order_id against this invoice's order_id,
     * so the items are always those of the order being billed.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    /**
     * Whether the invoice has reached a final status (paid) and must
     * no longer be modified.
     */
    public function isLocked(): bool
    {
        return $this->status->isFinal();
    }

    /**
     * Mark the invoice as paid and record the payment timestamp.
     *
     * This is the single entry point used by both the Filament
     * action and the n8n "mark invoice paid" API endpoint.
     */
    public function markAsPaid(): void
    {
        $this->update([
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
