<?php

namespace Perspikapps\KlickPlanning\Contracts;

use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Perspikapps\KlickPlanning\Data\PlannedMission;
use Perspikapps\KlickPlanning\Data\PlanningSubject;

interface ProvidesMissions
{
    /**
     * Missions planned for the subject within the period.
     *
     * @return Collection<int, PlannedMission>
     */
    public function missions(PlanningSubject $subject, CarbonPeriod $period): Collection;
}
