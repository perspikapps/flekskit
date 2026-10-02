<?php

namespace Perspikapps\KlickPlanning\Contracts;

use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Perspikapps\KlickPlanning\Data\MaintenanceRequest;
use Perspikapps\KlickPlanning\Data\PlannedItemRef;
use Perspikapps\KlickPlanning\Data\PlannedMission;
use Perspikapps\KlickPlanning\Data\PlanningAsset;

interface SchedulesMaintenance
{
    /**
     * Plan a maintenance operation on an asset.
     */
    public function scheduleMaintenance(MaintenanceRequest $request): PlannedItemRef;

    /**
     * Maintenance planned on the asset within the period.
     *
     * @return Collection<int, PlannedMission>
     */
    public function upcomingMaintenance(PlanningAsset $asset, CarbonPeriod $period): Collection;
}
