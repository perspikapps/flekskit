<?php

namespace Modules\Fiskal\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Fiskal\Exceptions\FiscalPeriodClosedException;
use Modules\Fiskal\Exceptions\TransportSpanExceededException;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\ClosedPeriods;

/**
 * Long press on a Grey day: mark it as travel, or unmark it.
 *
 * A journey spans at most two days — the evening you leave and the morning you
 * arrive. Two adjacent transport days merge into one group so the calendar can
 * draw them as a single connected pill; splitting one off gives the survivor a
 * group of its own.
 */
class ToggleDayTransport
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

        return $entry->is_transport
            ? $this->remove($entry)
            : $this->add($entry, $userId, $date);
    }

    private function add(DayEntry $entry, int $userId, string $date): DayEntry
    {
        $previous = $this->neighbour($userId, $date, -1);
        $next = $this->neighbour($userId, $date, 1);

        // Either both neighbours travel, or one of them already travels with a
        // partner: joining would make a three-day journey.
        if ($this->isTransport($previous) && $this->isTransport($next)) {
            throw TransportSpanExceededException::make();
        }

        $partner = $this->isTransport($previous) ? $previous : ($this->isTransport($next) ? $next : null);

        if ($partner !== null && $this->groupSize($userId, $partner) >= 2) {
            throw TransportSpanExceededException::make();
        }

        $entry->is_transport = true;
        $entry->transport_group_id = $partner?->transport_group_id ?? (string) Str::uuid();
        $entry->save();

        // A lone transport day saved before this feature existed may carry no
        // group; adopting the new one keeps the pair drawable.
        if ($partner !== null && $partner->transport_group_id !== $entry->transport_group_id) {
            $partner->transport_group_id = $entry->transport_group_id;
            $partner->save();
        }

        return $entry;
    }

    private function remove(DayEntry $entry): DayEntry
    {
        $group = $entry->transport_group_id;

        $entry->is_transport = false;
        $entry->transport_group_id = null;
        $entry->save();

        if ($group === null) {
            return $entry;
        }

        // Whatever is left of the pair becomes a group of one.
        DayEntry::query()
            ->forUser((int) $entry->user_id)
            ->where('transport_group_id', $group)
            ->each(function (DayEntry $survivor): void {
                $survivor->transport_group_id = (string) Str::uuid();
                $survivor->save();
            });

        return $entry;
    }

    private function neighbour(int $userId, string $date, int $offset): ?DayEntry
    {
        $neighbourDate = CarbonImmutable::parse($date)->addDays($offset)->toDateString();

        return DayEntry::query()
            ->forUser($userId)
            ->where('date', $neighbourDate)
            ->first();
    }

    private function isTransport(?DayEntry $entry): bool
    {
        return $entry?->is_transport === true;
    }

    private function groupSize(int $userId, DayEntry $entry): int
    {
        if ($entry->transport_group_id === null) {
            return 1;
        }

        return DayEntry::query()
            ->forUser($userId)
            ->where('transport_group_id', $entry->transport_group_id)
            ->count();
    }
}
