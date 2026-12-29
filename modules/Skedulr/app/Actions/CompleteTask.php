<?php

namespace Modules\Skedulr\Actions;

use Illuminate\Validation\ValidationException;
use Modules\Skedulr\Models\Task;

/**
 * CompleteTask Action
 *
 * Marks a task as done. A task that is already done keeps its completion date.
 * A task whose dependency is not completed is refused.
 */
class CompleteTask
{
    public function handle(Task $task): Task
    {
        if (! $task->isCompleted()) {
            if (! $task->unsetRelation('dependsOnTask')->canStart()) {
                throw ValidationException::withMessages([
                    'status' => "Complete \"{$task->dependsOnTask->title}\" first: \"{$task->title}\" depends on it.",
                ]);
            }

            $task->update([
                'status' => Task::STATUS_COMPLETED,
                'progress_percentage' => 100,
                'completed_at' => now(),
            ]);
        }

        return $task;
    }
}
