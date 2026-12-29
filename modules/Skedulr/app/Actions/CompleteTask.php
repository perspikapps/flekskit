<?php

namespace Modules\Skedulr\Actions;

use Modules\Skedulr\Models\Task;

/**
 * CompleteTask Action
 *
 * Marks a task as done. A task that is already done keeps its completion date.
 */
class CompleteTask
{
    public function handle(Task $task): Task
    {
        if (! $task->isCompleted()) {
            $task->update([
                'status' => Task::STATUS_COMPLETED,
                'progress_percentage' => 100,
                'completed_at' => now(),
            ]);
        }

        return $task;
    }
}
