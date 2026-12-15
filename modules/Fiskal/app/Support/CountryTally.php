<?php

namespace Modules\Fiskal\Support;

/**
 * One country's row in a breakdown table.
 *
 * Actual covers days up to and including today; Planned covers future days
 * already assigned. Both are facts on the calendar — neither is an estimate.
 */
final readonly class CountryTally
{
    public function __construct(
        public int $countryId,
        public string $name,
        public string $color,
        public int $actual,
        public int $planned,
    ) {}

    public function total(): int
    {
        return $this->actual + $this->planned;
    }
}
