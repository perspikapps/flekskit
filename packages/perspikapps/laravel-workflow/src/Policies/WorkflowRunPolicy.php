<?php

namespace Perspikapps\LaravelWorkflow\Policies;

use App\Models\User;
use Perspikapps\LaravelWorkflow\Models\WorkflowRun;

/**
 * A run is private to the user who started it. Keep in step with WorkflowRun::scopeVisibleTo().
 */
class WorkflowRunPolicy
{
    public function view(User $user, WorkflowRun $run): bool
    {
        return $run->user_id === $user->id && $user->belongsToTeam($run->team);
    }

    public function update(User $user, WorkflowRun $run): bool
    {
        return $this->view($user, $run);
    }
}
