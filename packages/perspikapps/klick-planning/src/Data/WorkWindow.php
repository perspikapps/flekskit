<?php

namespace Perspikapps\KlickPlanning\Data;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A continuous period during which a subject is planned to work
 * (a shift). Consumers use it to decide, e.g., whether tracking is lawful.
 */
final readonly class WorkWindow
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public ?PlannedItemRef $reference = null,
        public ?string $label = null,
    ) {}

    /**
     * Whether the given instant falls inside the window (start inclusive, end exclusive).
     */
    public function contains(CarbonInterface $at): bool
    {
        return $at->greaterThanOrEqualTo($this->start) && $at->lessThan($this->end);
    }
}
