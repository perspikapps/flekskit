<?php

namespace Perspikapps\KlickPlanning\Enums;

/**
 * Normalised lifecycle of a planned item, whatever the planner's own
 * vocabulary (Skedulr uses draft/pending/accepted/refused/...).
 */
enum PlannedItemStatus: string
{
    case Planned = 'planned';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Cancelled = 'cancelled';

    /**
     * Whether an item in this status still defines an active window.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Planned, self::Confirmed, self::InProgress], true);
    }
}
