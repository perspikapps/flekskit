<?php

namespace Modules\Fiskal\Support;

use DateInterval;
use DateTimeImmutable;

/**
 * A single fiscal year window for one country, as calendar dates.
 *
 * Everything here works on YYYY-MM-DD strings, with DateTimeImmutable used only
 * as a calculator. No instant and no timezone ever crosses this boundary, which
 * is what keeps a day from drifting into its neighbour.
 */
final readonly class FiscalYear
{
    public function __construct(
        public string $start,
        public string $end,
    ) {}

    /**
     * The fiscal year of a country that contains the given calendar date.
     *
     * A start day past the end of its month (e.g. 31 in February) clamps to the
     * last day of that month, so no configuration can produce an invalid date.
     */
    public static function containing(string $date, int $startMonth, int $startDay): self
    {
        $day = new DateTimeImmutable($date);
        $year = (int) $day->format('Y');

        $startThisYear = self::startFor($year, $startMonth, $startDay);

        $start = $day->format('Y-m-d') < $startThisYear->format('Y-m-d')
            ? self::startFor($year - 1, $startMonth, $startDay)
            : $startThisYear;

        return new self(
            $start->format('Y-m-d'),
            $start->add(new DateInterval('P1Y'))->sub(new DateInterval('P1D'))->format('Y-m-d'),
        );
    }

    /**
     * The fiscal year immediately after this one.
     */
    public function next(int $startMonth, int $startDay): self
    {
        return self::containing(
            (new DateTimeImmutable($this->end))->add(new DateInterval('P1D'))->format('Y-m-d'),
            $startMonth,
            $startDay,
        );
    }

    public function contains(string $date): bool
    {
        return $date >= $this->start && $date <= $this->end;
    }

    /**
     * "2026" for a calendar-aligned year, "FY 2026-27" otherwise.
     */
    public function label(): string
    {
        $start = new DateTimeImmutable($this->start);
        $year = (int) $start->format('Y');

        if ($start->format('m-d') === '01-01') {
            return (string) $year;
        }

        return sprintf('FY %d-%s', $year, substr((string) ($year + 1), -2));
    }

    /**
     * Inclusive day count, leap years included by construction.
     */
    public function days(): int
    {
        $start = new DateTimeImmutable($this->start);
        $end = new DateTimeImmutable($this->end);

        return (int) $start->diff($end)->days + 1;
    }

    private static function startFor(int $year, int $month, int $day): DateTimeImmutable
    {
        $firstOfMonth = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $daysInMonth = (int) $firstOfMonth->format('t');

        return $firstOfMonth->setDate($year, $month, min($day, $daysInMonth));
    }
}
