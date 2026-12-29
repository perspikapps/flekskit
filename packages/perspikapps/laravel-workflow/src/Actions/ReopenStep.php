<?php

namespace Perspikapps\LaravelWorkflow\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelWorkflow\Models\WorkflowRun;
use Perspikapps\LaravelWorkflow\Models\WorkflowRunStep;

class ReopenStep
{
    /**
     * Reopen a completed step, and its run with it.
     */
    public function handle(User $user, WorkflowRunStep $step): void
    {
        Gate::forUser($user)->authorize('update', $step->run);

        DB::transaction(function () use ($step): void {
            $run = WorkflowRun::lockForUpdate()->findOrFail($step->workflow_run_id);

            $step->update(['completed_at' => null]);
            $run->update(['completed_at' => null]);
        });
    }
}
