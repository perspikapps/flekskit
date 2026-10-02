<?php

namespace Perspikapps\KlickPlanning\Contracts;

use Perspikapps\KlickPlanning\Data\PlannedItemRef;
use Perspikapps\KlickPlanning\Data\WorkWindowRequest;

interface SchedulesWorkWindows
{
    /**
     * Plan a work window (shift) for a subject.
     */
    public function createWorkWindow(WorkWindowRequest $request): PlannedItemRef;
}
