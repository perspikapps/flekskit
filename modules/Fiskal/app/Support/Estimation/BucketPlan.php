<?php

namespace Modules\Fiskal\Support\Estimation;

use Modules\Fiskal\Enums\AllowanceStatus;
use Modules\Fiskal\Support\FiscalYear;

/**
 * A (country, fiscal year) allowance bucket — the unit a maximum applies to.
 */
final readonly class BucketPlan
{
    public function __construct(
        public int $countryId,
        public FiscalYear $fiscalYear,
        public ?int $maximum,
        public int $actual,
        public int $planned,
        public float $naturalTotal,
        public int $allocated,
        public int $remaining,
        public int $overrun,
        public bool $reachedCap,
    ) {}

    public function used(): int
    {
        return $this->actual + $this->planned;
    }

    /**
     * Days still available after the balanced plan is taken into account.
     */
    public function headroom(): int
    {
        return $this->remaining - $this->allocated;
    }

    public function status(): AllowanceStatus
    {
        if ($this->maximum === null) {
            return AllowanceStatus::Green;
        }

        return AllowanceStatus::fromRemaining($this->maximum - $this->used(), $this->maximum);
    }

    public function label(): string
    {
        return $this->fiscalYear->label();
    }
}
