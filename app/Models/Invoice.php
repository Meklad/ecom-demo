<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\InvoiceStatus;

/**
 * Class Invoice
 *
 * The billing document for an order (1:1 — one order has at
 * most one invoice). The amount is copied from the order total
 * at issue time. Marking an invoice paid sets paid_at; a
 * scheduled job (or n8n workflow) can flip overdue unpaid
 * invoices based on issued_at.
 *
 * @property int          $id
 * @property string       $invoice_number Unique, e.g. "INV-2026-0001"
 * @property int          $order_id
 * @property InvoiceStatus $status
 * @property string       $amount   Decimal(10,2), copied from order total
 * @property \Carbon\Carbon|null $issued_at
 * @property \Carbon\Carbon|null $paid_at Null until the invoice is paid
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