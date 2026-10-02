<?php

namespace Perspikapps\KlickPlanning\Exceptions;

use Perspikapps\KlickPlanning\Enums\PlanningCapability;
use RuntimeException;

/**
 * Thrown when a write is requested from a planner that does not support it.
 */
class PlanningCapabilityUnavailable extends RuntimeException
{
    public static function for(string $planner, PlanningCapability $capability): self
    {
        return new self(sprintf('Planner [%s] does not support [%s].', $planner, $capability->value));
    }
}
