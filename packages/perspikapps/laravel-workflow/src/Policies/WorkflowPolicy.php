<?php

namespace Perspikapps\LaravelWorkflow\Policies;

use App\Models\Team;
use App\Models\User;
use Perspikapps\LaravelWorkflow\Models\Workflow;

/**
 * A workflow is private to the user who created it. Keep in step with Workflow::scopeVisibleTo().
 */
class WorkflowPolicy
{
    /**
     * Without a team, answers whether the user may create workflows at all.
     */
    public function create(User $user, ?Team $team = null): bool
    {
        return $team === null || $user->belongsToTeam($team);
    }

    public function view(User $user, Workflow $workflow): bool
    {
        return $workflow->user_id === $user->id && $user->belongsToTeam($workflow->team);
    }
}
