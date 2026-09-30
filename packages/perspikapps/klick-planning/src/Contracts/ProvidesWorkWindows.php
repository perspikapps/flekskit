<?php

namespace Perspikapps\KlickPlanning\Contracts;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Perspikapps\KlickPlanning\Data\PlanningSubject;
use Perspikapps\KlickPlanning\Data\WorkWindow;

interface ProvidesWorkWindows
{
    /**
     * Work windows (shifts) of the subject overlapping the period, recurrences expanded.
     *
     * @return Collection<int, WorkWindow>
     */
    public function workWindows(PlanningSubject $subject, CarbonPeriod $period): Collection;

    /**
     * The work window the subject is in at the given instant, if any.
     */
    public function activeWorkWindow(PlanningSubject $subject, CarbonInterface $at): ?WorkWindow;
}
