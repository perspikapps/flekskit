<?php

namespace Modules\Skedulr\Actions;

use Modules\Skedulr\Models\Task;

/**
 * DuplicateTask Action
 *
 * Copies a task as new work: the copy starts pending, with its own calendar UID.
 */
class DuplicateTask
{
    public function handle(Task $task): Task
    {
        $copy = $task->replicate(['ics_uid', 'last_email_sent', 'completed_at'])->fill([
            'status' => Task::STATUS_PENDING,
            'progress_percentage' => 0,
        ]);
        $copy->save();
        $copy->generateIcsUid();

        return $copy;
    }
}
