<?php

/**
 * Tier enum
 *
 * @description The lifetime entitlement tiers a GitKlue user can hold.
 */

namespace Modules\GitKlue\Enums;

enum Tier: string
{
    case Free = 'free';
    case Hobby = 'hobby';
    case Pro = 'pro';

    /**
     * Human readable label for the tier.
     */
    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Hobby => 'Hobby',
            self::Pro => 'Pro',
        };
    }

    /**
     * Rank used to compare tiers; higher is more capable.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Free => 0,
            self::Hobby => 1,
            self::Pro => 2,
        };
    }

    /**
     * Whether this tier is at least as capable as the given one.
     */
    public function atLeast(self $tier): bool
    {
        return $this->rank() >= $tier->rank();
    }

    /**
     * Whether branch-name and commit author/date filtering are unlocked.
     */
    public function canFilter(): bool
    {
        return $this->atLeast(self::Hobby);
    }

    /**
     * Whether the GitHub Actions workflow toolbar is unlocked.
     */
    public function canDispatchWorkflows(): bool
    {
        return $this === self::Pro;
    }

    /**
     * Whether the tier bypasses the repository slot limit entirely.
     */
    public function hasUnlimitedRepos(): bool
    {
        return $this === self::Pro;
    }
}
