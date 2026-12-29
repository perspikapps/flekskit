<?php

namespace Modules\Skedulr\Actions;

use Modules\Skedulr\Models\Task;

/**
 * CheckTaskPlan Action
 *
 * Finds what is wrong with the dates and the dependency of a task before it is saved.
 */
class CheckTaskPlan
{
    /**
     * @return array<string, string> One message for each attribute at fault, empty when the plan is right
     */
    public function handle(Task $task): array
    {
        $errors = [];

        if ($task->start_date && $task->end_date?->isBefore($task->start_date)) {
            $errors['end_date'] = 'The end date cannot be before the start date.';
        }

        $date = $task->start_date ?? $task->end_date;

        if (! $date && ($task->recurrence_rules['freq'] ?? null)) {
            $errors['recurrence_rules.freq'] = 'A task that repeats needs a start or an end date.';
        }

        if ($date && $task->recurrence_end?->copy()->endOfDay()->isBefore($date)) {
            $errors['recurrence_end'] = 'The task cannot stop repeating before its own date.';
        }

        if ($this->dependsOnItself($task)) {
            $errors['depends_on_task_id'] = 'This task already comes before the one you chose, so it cannot depend on it.';
        } elseif (
            in_array($task->status, [Task::STATUS_IN_PROGRESS, Task::STATUS_COMPLETED], true)
            && $task->isDirty(['status', 'depends_on_task_id'])
            && ! $task->unsetRelation('dependsOnTask')->canStart()
        ) {
            $errors['status'] = "Complete \"{$task->dependsOnTask->title}\" first: this task depends on it.";
        }

        return $errors;
    }

    private function dependsOnItself(Task $task): bool
    {
        $next = $task->depends_on_task_id;
        $seen = [];

        while ($task->exists && $next && ! in_array($next, $seen)) {
            if ($next == $task->getKey()) {
                return true;
            }

            $seen[] = $next;
            // A deleted task can be restored, so it still counts
            $next = Task::withTrashed()->whereKey($next)->value('depends_on_task_id');
        }

        return false;
    }
}
