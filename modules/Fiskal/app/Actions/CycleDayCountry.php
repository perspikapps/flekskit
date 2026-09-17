<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Exceptions\DayLockedException;
use Modules\Fiskal\Exceptions\FiscalPeriodClosedException;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\ClosedPeriods;

/**
 * Advance one day through the country cycle: Grey -> 1 -> 2 -> ... -> N -> Grey.
 *
 * The cycle order is the countries' sort order, which is why the country screen
 * lets it be dragged. The transport flag rides along untouched: transport is a
 * property of the journey, not of the country you end up in.
 */
class CycleDayCountry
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

        if ($entry->is_locked) {
            throw DayLockedException::make();
        }

        $entry->country_id = $this->nextCountryId($userId, $entry->country_id);
        $entry->save();

        return $entry;
    }

    /**
     * The country after the current one, wrapping through Grey (null).
     */
    private function nextCountryId(int $userId, ?int $currentId): ?int
    {
        $ids = Country::query()->forUser($userId)->pluck('id')->all();

        if ($ids === []) {
            return null;
        }

        if ($currentId === null) {
            return $ids[0];
        }

        $position = array_search($currentId, $ids, strict: true);

        if ($position === false) {
            return $ids[0];
        }

        return $ids[$position + 1] ?? null;
    }
}
