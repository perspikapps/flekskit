<?php

namespace Modules\Fiskal\Actions;

use Carbon\CarbonImmutable;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\ClosedPeriods;
use Modules\Fiskal\Support\DayCell;

/**
 * Everything the month grid needs to draw itself, one cell at a time.
 *
 * Rendering is layered on purpose — fill, then the closed-period pastel
 * modifier, then borders — so the four states a day can be in (planned, locked,
 * travelling, settled) compose instead of competing.
 */
class BuildMonthCalendar
{
    /**
     * @return array<int, DayCell>  leading and trailing padding included, Monday first
     */
    public function handle(int $userId, string $month, ?string $today = null): array
    {
        $today ??= today()->toDateString();

        $first = CarbonImmutable::parse($month.'-01')->startOfDay();
        $last = $first->endOfMonth();

        $gridStart = $first->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $last->endOfWeek(CarbonImmutable::SUNDAY);

        $entries = DayEntry::query()
            ->forUser($userId)
            ->betweenDates($gridStart->toDateString(), $gridEnd->toDateString())
            ->get()
            ->keyBy(fn (DayEntry $entry): string => $entry->date);

        $colors = Country::query()->forUser($userId)->pluck('color', 'id')->all();
        $closed = ClosedPeriods::forUser($userId);

        $cells = [];
        $day = $gridStart;

        while ($day->lte($gridEnd)) {
            $date = $day->toDateString();
            $entry = $entries->get($date);
            $countryId = $entry?->country_id;

            $cells[] = new DayCell(
                date: $date,
                dayNumber: $day->day,
                inMonth: $day->month === $first->month,
                countryId: $countryId,
                color: $countryId === null ? null : ($colors[$countryId] ?? null),
                isFuture: $date > $today,
                isToday: $date === $today,
                isLocked: (bool) $entry?->is_locked,
                isTransport: (bool) $entry?->is_transport,
                transportGroupId: $entry?->transport_group_id,
                isClosed: $closed->isDayClosed($date),
            );

            $day = $day->addDay();
        }

        return $this->linkTransportPills($cells);
    }

    /**
     * Mark which end of a two-day journey each transport cell is, so the grid
     * can join them into one pill with a continuous dotted border.
     *
     * @param  array<int, DayCell>  $cells
     * @return array<int, DayCell>
     */
    private function linkTransportPills(array $cells): array
    {
        foreach ($cells as $index => $cell) {
            if (! $cell->isTransport || $cell->transportGroupId === null) {
                continue;
            }

            $previous = $cells[$index - 1] ?? null;
            $next = $cells[$index + 1] ?? null;

            $cells[$index] = $cell->withPill(
                joinsPrevious: $previous?->transportGroupId === $cell->transportGroupId,
                joinsNext: $next?->transportGroupId === $cell->transportGroupId,
            );
        }

        return $cells;
    }
}
