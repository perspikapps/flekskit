<?php

namespace Perspikapps\KlickPlanning\Contracts;

use Perspikapps\KlickPlanning\Enums\PlanningCapability;

/**
 * A planning backend (e.g. Skedulr). Implementations may support only a
 * subset of capabilities: reads of an unsupported capability return empty
 * results, writes throw PlanningCapabilityUnavailable.
 */
interface Planner extends ProvidesMissions, ProvidesWorkWindows, SchedulesMaintenance, SchedulesWorkWindows
{
    /**
     * Driver name the planner is registered under.
     */
    public function name(): string;

    /**
     * Whether the planner supports the capability.
     */
    public function supports(PlanningCapability $capability): bool;
}
