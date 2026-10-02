<?php

namespace Perspikapps\KlickPlanning\Data;

/**
 * The person work is planned for (a driver, a technician, ...).
 *
 * `kind` + `id` identify the consumer's own record (e.g. "telematik.driver", 42);
 * `userId` is the linked platform user when there is one — planners that
 * assign work to users (Skedulr) can only answer for subjects that have one.
 */
final readonly class PlanningSubject
{
    public function __construct(
        public string $kind,
        public int|string $id,
        public int $teamId,
        public ?int $userId = null,
        public ?string $label = null,
    ) {}
}
