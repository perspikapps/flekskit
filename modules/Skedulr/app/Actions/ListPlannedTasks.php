<?php

namespace Modules\Skedulr\Actions;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Skedulr\Models\Task;

/**
 * ListPlannedTasks Action
 *
 * Finds the tasks planned in a period, earliest first. A task with a single date counts on that date.
 */
class ListPlannedTasks
{
    /**
     * @param  Builder<Task>  $tasks  The tasks to choose from, such as those of one team
     * @return Collection<int, Task>
     */
    public function handle(Builder $tasks, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $tasks
            ->whereRaw('coalesce(start_date, end_date) <= ?', [$to->toDateTimeString()])
            ->whereRaw('coalesce(end_date, start_date) >= ?', [$from->toDateTimeString()])
            ->orderByRaw('coalesce(start_date, end_date)')
            ->orderBy('id')
            ->get();
    }
}
