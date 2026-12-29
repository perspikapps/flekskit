<?php

namespace Modules\Skedulr\Policies;

use App\Models\User;
use Modules\Skedulr\Models\Task;

/**
 * Every member of a task's team can manage it. Lists are limited to the
 * current team by the panel's tenant scope, not here.
 */
class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $user->belongsToTeam($task->team);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Task $task): bool
    {
        return $user->belongsToTeam($task->team);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->belongsToTeam($task->team);
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}
