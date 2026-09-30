<?php

namespace Perspikapps\KlickPlanning\Planners;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Perspikapps\KlickPlanning\Contracts\Planner;
use Perspikapps\KlickPlanning\Data\MaintenanceRequest;
use Perspikapps\KlickPlanning\Data\PlannedItemRef;
use Perspikapps\KlickPlanning\Data\PlanningAsset;
use Perspikapps\KlickPlanning\Data\PlanningSubject;
use Perspikapps\KlickPlanning\Data\WorkWindow;
use Perspikapps\KlickPlanning\Data\WorkWindowRequest;
use Perspikapps\KlickPlanning\Enums\PlanningCapability;
use Perspikapps\KlickPlanning\Exceptions\PlanningCapabilityUnavailable;

/**
 * Planner used when no planning module is enabled: nothing is planned.
 */
class NullPlanner implements Planner
{
    public function name(): string
    {
        return 'null';
    }

    public function supports(PlanningCapability $capability): bool
    {
        return false;
    }

    public function workWindows(PlanningSubject $subject, CarbonPeriod $period): Collection
    {
        return new Collection;
    }

    public function activeWorkWindow(PlanningSubject $subject, CarbonInterface $at): ?WorkWindow
    {
        return null;
    }

    public function createWorkWindow(WorkWindowRequest $request): PlannedItemRef
    {
        throw PlanningCapabilityUnavailable::for($this->name(), PlanningCapability::ScheduleWorkWindows);
    }

    public function missions(PlanningSubject $subject, CarbonPeriod $period): Collection
    {
        return new Collection;
    }

    public function scheduleMaintenance(MaintenanceRequest $request): PlannedItemRef
    {
        throw PlanningCapabilityUnavailable::for($this->name(), PlanningCapability::Maintenance);
    }

    public function upcomingMaintenance(PlanningAsset $asset, CarbonPeriod $period): Collection
    {
        return new Collection;
    }
}
