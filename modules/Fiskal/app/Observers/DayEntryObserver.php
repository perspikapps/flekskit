<?php

namespace Modules\Fiskal\Observers;

use Modules\Fiskal\Exceptions\FiscalPeriodClosedException;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Models\FiscalClosure;

/**
 * Application-side half of the closed-period guard.
 *
 * The database triggers are the backstop; this observer is what turns an
 * attempted write into a catchable domain exception instead of a driver error,
 * and it checks the day's previous date too so a row cannot be moved out of a
 * closed period.
 */
class DayEntryObserver
{
    public function saving(DayEntry $entry): void
    {
        $this->assertOpen($entry, (string) $entry->date);

        $original = $entry->getOriginal('date');

        if ($entry->exists && $original !== null) {
            $this->assertOpen($entry, substr((string) $original, 0, 10));
        }
    }

    public function deleting(DayEntry $entry): void
    {
        $this->assertOpen($entry, (string) $entry->date);
    }

    private function assertOpen(DayEntry $entry, string $date): void
    {
        $closed = FiscalClosure::query()
            ->forUser((int) $entry->user_id)
            ->where('period_start', '<=', $date)
            ->where('period_end', '>=', $date)
            ->exists();

        if ($closed) {
            throw FiscalPeriodClosedException::forDate($date);
        }
    }
}
