<?php

namespace Modules\Fiskal\Actions;

use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Models\DayEntry;
use Modules\Fiskal\Models\FiscalClosure;
use Modules\Fiskal\Support\FiscalPeriod;
use Modules\Fiskal\Support\FiscalYear;

/**
 * Every fiscal year of one country, from the first day the user ever recorded
 * up to the year they are living in now, each with its counts and its status.
 */
class ListFiscalPeriods
{
    /**
     * @return array<int, FiscalPeriod>  most recent first
     */
    public function handle(Country $country, ?string $today = null): array
    {
        $today ??= today()->toDateString();

        $firstDate = DayEntry::query()
            ->forUser((int) $country->user_id)
            ->min('date');

        if ($firstDate === null) {
            return [];
        }

        $firstDate = substr((string) $firstDate, 0, 10);

        $closures = FiscalClosure::query()
            ->forUser((int) $country->user_id)
            ->where('country_id', $country->id)
            ->get()
            ->keyBy(fn (FiscalClosure $closure): string => $closure->period_start);

        $breakdowns = new BuildPresenceBreakdown;
        $periods = [];
        $year = $country->fiscalYearContaining($today);

        while ($year->end >= $firstDate) {
            $periods[] = new FiscalPeriod(
                country: $country,
                fiscalYear: $year,
                breakdown: $breakdowns->forFiscalYear((int) $country->user_id, $year, $today),
                closure: $closures->get($year->start),
                isCurrent: $year->contains($today),
            );

            $year = FiscalYear::containing(
                $this->dayBefore($year->start),
                $country->fiscal_year_start_month,
                $country->fiscal_year_start_day,
            );
        }

        return $periods;
    }

    private function dayBefore(string $date): string
    {
        return (new \DateTimeImmutable($date))->sub(new \DateInterval('P1D'))->format('Y-m-d');
    }
}
