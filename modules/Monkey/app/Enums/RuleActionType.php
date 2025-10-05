<?php

namespace Modules\Monkey\Enums;

/**
 * Rule Action Type Enum
 *
 * @package Modules\Monkey\Enums
 * @description Defines monitoring rule action types
 */
enum RuleActionType: string
{
    case REMOVE_TOKENS = 'remove_tokens';
    case REWARD_TOKENS = 'reward_tokens';

    /**
     * Get human-readable label
     */
    public function label(): string
    {
        return match($this) {
            self::REMOVE_TOKENS => 'Remove Tokens',
            self::REWARD_TOKENS => 'Reward Tokens',
        };
    }
}
