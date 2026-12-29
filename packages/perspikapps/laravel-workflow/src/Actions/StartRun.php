<?php

namespace Perspikapps\LaravelWorkflow\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelWorkflow\Events\RunStarted;
use Perspikapps\LaravelWorkflow\Models\Workflow;
use Perspikapps\LaravelWorkflow\Models\WorkflowRun;

class StartRun
{
    public function handle(User $user, Workflow $workflow): WorkflowRun
    {
        Gate::forUser($user)->authorize('view', $workflow);

        return DB::transaction(function () use ($user, $workflow): WorkflowRun {
            $run = $workflow->runs()->create([
                'team_id' => $workflow->team_id,
                'user_id' => $user->id,
                'name' => $workflow->name,
            ]);

            foreach ($workflow->steps()->get() as $step) {
                $run->steps()->create($step->only(['position', 'name', 'description']));
            }

            RunStarted::dispatch($run);

            return $run;
        });
    }
}
