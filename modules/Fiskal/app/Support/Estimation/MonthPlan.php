<?php

namespace Modules\Fiskal\Support\Estimation;

/**
 * One row of the per-country month table on the Estimation tab.
 */
final readonly class MonthPlan
{
    public function __construct(
        public string $month,
        public int $undefinedDays,
        public int $planned,
        public float $rate,
        public float $demand,
        public int $allocated,
        public bool $lowData,
    ) {}

    /**
     * What the calendar will end up showing for this country and month:
     * the days already assigned plus the days the engine allocated.
     */
    public function plan(): int
    {
        return $this->planned + $this->allocated;
    }

    /**
     * Positive when the plan gives this country more than its habits ask for,
     * negative when days had to move elsewhere.
     */
    public function margin(): float
    {
        return $this->allocated - $this->demand;
    }
}
