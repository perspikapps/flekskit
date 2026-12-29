<?php

namespace Perspikapps\LaravelWorkflow\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelWorkflow\Events\RunCompleted;
use Perspikapps\LaravelWorkflow\Events\StepCompleted;
use Perspikapps\LaravelWorkflow\Models\WorkflowRun;
use Perspikapps\LaravelWorkflow\Models\WorkflowRunStep;

class CompleteStep
{
    /**
     * Complete a step, and its run when no step is left. Does nothing if the step is already completed.
     */
    public function handle(User $user, WorkflowRunStep $step): void
    {
        Gate::forUser($user)->authorize('update', $step->run);

        DB::transaction(function () use ($step): void {
            // Locked so that two last steps completed at once cannot both miss the end of the run.
            $run = WorkflowRun::lockForUpdate()->findOrFail($step->workflow_run_id);
            $step->refresh();

            if ($step->completed_at) {
                return;
            }

            $step->update(['completed_at' => now()]);
            StepCompleted::dispatch($step);

            if ($run->steps()->whereNull('completed_at')->doesntExist()) {
                $run->update(['completed_at' => now()]);
                RunCompleted::dispatch($run);
            }
        });
    }
}
