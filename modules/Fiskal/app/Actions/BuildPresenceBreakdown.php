<?php

namespace Modules\Fiskal\Actions;

use Carbon\CarbonImmutable;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Support\Breakdown;
use Modules\Fiskal\Support\CountryTally;
use Modules\Fiskal\Support\FiscalYear;

/**
 * Count days per country over an arbitrary window.
 *
 * The counting rule is one line and the whole screen depends on it: a day
 * counts for a country when it carries that country, transport days included.
 * Grey days count for nobody, which is exactly why they are the pool the
 * estimation engine gets to allocate.
 */
class BuildPresenceBreakdown
{
    public function handle(int $userId, string $start, string $end, ?string $today = null): Breakdown
    {
        $today ??= today()->toDateString();

        $countries = Country::query()->forUser($userId)->get();

        $entries = DayEntry::query()
            ->forUser($userId)
            ->betweenDates($start, $end)
            ->get();

        $tallies = [];

        foreach ($countries as $country) {
            $days = $entries->where('country_id', $country->id);

            $tallies[] = new CountryTally(
                countryId: $country->id,
                name: $country->name,
                color: $country->color,
                actual: $days->filter(fn (DayEntry $entry): bool => $entry->date <= $today)->count(),
                planned: $days->filter(fn (DayEntry $entry): bool => $entry->date > $today)->count(),
            );
        }

        $totalDays = CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) + 1;
        $assigned = $entries->whereNotNull('country_id')->count();

        return new Breakdown(
            start: $start,
            end: $end,
            tallies: $tallies,
            transportDays: $entries->where('is_transport', true)->count(),
            // Days with no row at all are undefined too, so undefined is what
            // the window has left over rather than what the table holds.
            undefinedDays: $totalDays - $assigned,
            totalDays: $totalDays,
        );
    }

    /**
     * The breakdown for one calendar month.
     */
    public function forMonth(int $userId, string $month, ?string $today = null): Breakdown
    {
        $first = CarbonImmutable::parse($month.'-01');

        return $this->handle($userId, $first->toDateString(), $first->endOfMonth()->toDateString(), $today);
    }

    /**
     * The breakdown for one calendar year — leap years handled by the date
     * arithmetic rather than by a day count.
     */
    public function forCalendarYear(int $userId, int $year, ?string $today = null): Breakdown
    {
        return $this->handle($userId, "{$year}-01-01", "{$year}-12-31", $today);
    }

    /**
     * The breakdown over one country's fiscal window. Every country is counted
     * over that same window, which is the point: it answers "while I was inside
     * this country's fiscal year, where was I?".
     */
    public function forFiscalYear(int $userId, FiscalYear $year, ?string $today = null): Breakdown
    {
        return $this->handle($userId, $year->start, $year->end, $today);
    }
}
