<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Exceptions\FiscalPeriodClosedException;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\ClosedPeriods;

/**
 * Long press on a coloured day: pin it, or release it.
 *
 * A locked day refuses taps, which is what makes it safe to plan around a day
 * that is genuinely fixed — a flight, a signing, a board meeting.
 */
class ToggleDayLock
{
    public function handle(int $userId, string $date): DayEntry
    {
        if (ClosedPeriods::forUser($userId)->isDayClosed($date)) {
            throw FiscalPeriodClosedException::forDate($date);
        }

        $entry = DayEntry::query()->firstOrNew([
            'user_id' => $userId,
            'date' => $date,
        ]);

        // Locking a Grey day would pin an absence of information, and on a Grey
        // day the long press already means "toggle transport" — so there would
        // be no gesture left to unlock it. Unlocking always stays available.
        if ($entry->country_id === null && ! $entry->is_locked) {
            return $entry;
        }

        $entry->is_locked = ! $entry->is_locked;
        $entry->save();

        return $entry;
    }
}
