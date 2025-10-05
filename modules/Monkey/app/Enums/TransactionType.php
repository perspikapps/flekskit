<?php

namespace Modules\Monkey\Enums;

/**
 * Transaction Type Enum
 *
 * @package Modules\Monkey\Enums
 * @description Defines token transaction types
 */
enum TransactionType: string
{
    case PURCHASE = 'purchase';
    case INVOICE_PAYMENT = 'invoice_payment';
    case ADMIN_ADJUSTMENT = 'admin_adjustment';
    case RULE_REMOVAL = 'rule_removal';
    case RULE_REWARD = 'rule_reward';
    case SUBSCRIPTION_PAYMENT = 'subscription_payment';

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match($this) {
            self::PURCHASE => 'Token Purchase',
            self::INVOICE_PAYMENT => 'Invoice Payment',
            self::ADMIN_ADJUSTMENT => 'Admin Adjustment',
            self::RULE_REMOVAL => 'Rule-Based Removal',
            self::RULE_REWARD => 'Rule-Based Reward',
            self::SUBSCRIPTION_PAYMENT => 'Subscription Payment',
        };
    }
}
