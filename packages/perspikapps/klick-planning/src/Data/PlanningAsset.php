<?php

namespace Perspikapps\KlickPlanning\Data;

/**
 * A thing work is planned on (a vehicle, a machine, ...).
 */
final readonly class PlanningAsset
{
    public function __construct(
        public string $kind,
        public int|string $id,
        public int $teamId,
        public string $label,
    ) {}
}
