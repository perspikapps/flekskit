<?php

namespace Modules\Fiskal\Support;

/**
 * Day counts over one window, per country, plus what the window has left over.
 */
final readonly class Breakdown
{
    /**
     * @param  array<int, CountryTally>  $tallies
     */
    public function __construct(
        public string $start,
        public string $end,
        public array $tallies,
        public int $transportDays,
        public int $undefinedDays,
        public int $totalDays,
    ) {}

    public function tallyFor(int $countryId): ?CountryTally
    {
        foreach ($this->tallies as $tally) {
            if ($tally->countryId === $countryId) {
                return $tally;
            }
        }

        return null;
    }

    public function assignedDays(): int
    {
        return array_sum(array_map(fn (CountryTally $tally): int => $tally->total(), $this->tallies));
    }

    /**
     * Rows ready for a CSV export or a table, in country order.
     *
     * @return array<int, array<string, int|string>>
     */
    public function rows(): array
    {
        return array_map(fn (CountryTally $tally): array => [
            'Country' => $tally->name,
            'Actual' => $tally->actual,
            'Planned' => $tally->planned,
            'Total' => $tally->total(),
        ], $this->tallies);
    }
}
