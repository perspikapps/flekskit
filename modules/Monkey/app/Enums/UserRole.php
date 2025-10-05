<?php

namespace Modules\Monkey\Enums;

/**
 * User Role Enum
 *
 * @package Modules\Monkey\Enums
 * @description Defines user role types for the token banking system
 */
enum UserRole: string
{
    case END_USER = 'end_user';
    case PROVIDER = 'provider';
    case ADMINISTRATOR = 'administrator';

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match($this) {
            self::END_USER => 'End User',
            self::PROVIDER => 'Provider',
            self::ADMINISTRATOR => 'Administrator',
        };
    }

    /**
     * Check if role can initiate transfers
     */
    public function canInitiateTransfers(): bool
    {
        return match($this) {
            self::END_USER => true,  // Can pay invoices
            self::PROVIDER => false, // Cannot initiate transfers
            self::ADMINISTRATOR => true, // Unrestricted
        };
    }

    /**
     * Check if role can receive direct payments
     */
    public function canReceiveDirectPayments(): bool
    {
        return match($this) {
            self::END_USER => false,
            self::PROVIDER => true,
            self::ADMINISTRATOR => true,
        };
    }
}
