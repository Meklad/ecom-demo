<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
        };
    }

    /**
     * Whether this status ends the invoice's lifecycle, after which the
     * invoice can no longer be modified.
     */
    public function isFinal(): bool
    {
        return $this === self::Paid;
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::Paid => 'success',
            self::Overdue => 'danger',
        };
    }
}
