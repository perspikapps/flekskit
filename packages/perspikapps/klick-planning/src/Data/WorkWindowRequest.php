<?php

namespace Perspikapps\KlickPlanning\Data;

use Carbon\CarbonImmutable;

/**
 * Request to create a work window (shift), optionally recurring.
 */
final readonly class WorkWindowRequest
{
    /**
     * @param  array{freq: string, interval?: int, byweekday?: list<string>}|null  $recurrence
     */
    public function __construct(
        public PlanningSubject $subject,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $title,
        public ?array $recurrence = null,
        public ?CarbonImmutable $recurrenceEnd = null,
        public ?int $createdBy = null,
    ) {}
}
