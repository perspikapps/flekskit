<?php

namespace Modules\Monkey\Enums;

/**
 * Invoice Status Enum
 *
 * @package Modules\Monkey\Enums
 * @description Defines invoice status types
 */
enum InvoiceStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match($this) {
            self::PENDING => 'Pending',
            self::PAID => 'Paid',
            self::EXPIRED => 'Expired',
            self::CANCELLED => 'Cancelled',
        };
    }

    /**
     * Check if invoice can be paid
     */
    public function canBePaid(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Check if invoice can be cancelled
     */
    public function canBeCancelled(): bool
    {
        return $this === self::PENDING;
    }
}
