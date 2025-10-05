<?php

namespace Modules\Monkey\Enums;

/**
 * Subscription Status Enum
 *
 * @package Modules\Monkey\Enums
 * @description Defines subscription status types
 */
enum SubscriptionStatus: string
{
    case ACTIVE = 'active';
    case PENDING_RETRY = 'pending_retry';
    case SUSPENDED = 'suspended';
    case CANCELLED = 'cancelled';

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match($this) {
            self::ACTIVE => 'Active',
            self::PENDING_RETRY => 'Pending Retry',
            self::SUSPENDED => 'Suspended',
            self::CANCELLED => 'Cancelled',
        };
    }

    /**
     * Check if subscription is active
     */
    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * Check if subscription can be reactivated
     */
    public function canBeReactivated(): bool
    {
        return $this === self::SUSPENDED;
    }
}
