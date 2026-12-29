<?php

namespace Perspikapps\LaravelWorkflow\Actions;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Perspikapps\LaravelWorkflow\Models\Workflow;

class CreateWorkflow
{
    /**
     * @param  array<int, array{name: string, description?: string|null}>  $steps  In the order to follow
     */
    public function handle(User $user, Team $team, string $name, array $steps, ?string $description = null): Workflow
    {
        Gate::forUser($user)->authorize('create', [Workflow::class, $team]);

        $data = Validator::make(compact('name', 'description', 'steps'), [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.name' => ['required', 'string', 'max:255'],
            'steps.*.description' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($user, $team, $data): Workflow {
            $workflow = Workflow::create([
                'team_id' => $team->id,
                'user_id' => $user->id,
                'name' => $data['name'],
                'description' => $data['description'],
            ]);

            foreach (array_values($data['steps']) as $index => $step) {
                $workflow->steps()->create(['position' => $index + 1] + $step);
            }

            return $workflow;
        });
    }
}
