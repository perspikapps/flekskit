<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Perspikapps\LaravelWorkflow\Actions\CompleteStep;
use Perspikapps\LaravelWorkflow\Actions\CreateWorkflow;
use Perspikapps\LaravelWorkflow\Actions\ReopenStep;
use Perspikapps\LaravelWorkflow\Actions\StartRun;
use Perspikapps\LaravelWorkflow\Events\RunCompleted;
use Perspikapps\LaravelWorkflow\Events\RunStarted;
use Perspikapps\LaravelWorkflow\Events\StepCompleted;
use Perspikapps\LaravelWorkflow\Models\Workflow;
use Perspikapps\LaravelWorkflow\Models\WorkflowRun;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->ownedTeams()->first();
    $this->teammate = User::factory()->create();
    $this->team->users()->attach($this->teammate);
    $this->stranger = User::factory()->withPersonalTeam()->create();

    $this->workflow = app(CreateWorkflow::class)->handle($this->user, $this->team, 'Move house', [
        ['name' => 'Book a van'],
        ['name' => 'Pack', 'description' => 'Kitchen first'],
    ]);
});

it('creates a workflow with its steps in order', function () {
    expect($this->workflow->team_id)->toBe($this->team->id)
        ->and($this->workflow->steps->pluck('name', 'position')->all())->toBe([1 => 'Book a van', 2 => 'Pack']);
});

it('refuses a workflow without usable steps', function (array $steps) {
    expect(fn () => app(CreateWorkflow::class)->handle($this->user, $this->team, 'Empty', $steps))
        ->toThrow(ValidationException::class);

    expect(Workflow::count())->toBe(1);
})->with([
    'no steps' => [[]],
    'blank step name' => [[['name' => ' ']]],
]);

it('refuses to create a workflow in a team the user is not in', function () {
    app(CreateWorkflow::class)->handle($this->stranger, $this->team, 'Intrusion', [['name' => 'Step']]);
})->throws(AuthorizationException::class);

it('starts a run with its own copy of the steps', function () {
    Event::fake([RunStarted::class]);

    $run = app(StartRun::class)->handle($this->user, $this->workflow);
    $this->workflow->delete();
    $run->refresh();

    expect($run->workflow_id)->toBeNull()
        ->and($run->name)->toBe('Move house')
        ->and($run->steps->pluck('description', 'name')->all())->toBe(['Book a van' => null, 'Pack' => 'Kitchen first'])
        ->and($run->progress)->toBe(0);
    Event::assertDispatched(RunStarted::class, fn ($event) => $event->run->is($run));
});

it('keeps a workflow private to the user who created it', function (string $other) {
    expect(Workflow::visibleTo($this->user)->pluck('id')->all())->toBe([$this->workflow->id])
        ->and(Workflow::visibleTo($this->{$other})->exists())->toBeFalse()
        ->and($this->{$other}->can('view', $this->workflow))->toBeFalse()
        ->and(fn () => app(StartRun::class)->handle($this->{$other}, $this->workflow))->toThrow(AuthorizationException::class);
})->with(['teammate', 'stranger']);

it('completes the run with its last step', function () {
    Event::fake([StepCompleted::class, RunCompleted::class]);
    [$first, $second] = app(StartRun::class)->handle($this->user, $this->workflow)->steps->all();

    app(CompleteStep::class)->handle($this->user, $second);
    app(CompleteStep::class)->handle($this->user, $second);
    $run = $second->run->fresh();

    expect($run->progress)->toBe(50)->and($run->completed_at)->toBeNull();
    Event::assertDispatchedTimes(StepCompleted::class, 1);
    Event::assertNotDispatched(RunCompleted::class);

    app(CompleteStep::class)->handle($this->user, $first);
    $run = $run->fresh();

    expect($run->progress)->toBe(100)->and($run->completed_at)->not->toBeNull();
    Event::assertDispatchedTimes(RunCompleted::class, 1);
});

it('reopens a step and its run', function () {
    $run = app(StartRun::class)->handle($this->user, $this->workflow);
    $run->steps->each(fn ($step) => app(CompleteStep::class)->handle($this->user, $step));

    app(ReopenStep::class)->handle($this->user, $run->steps->first());
    $run = $run->fresh();

    expect($run->progress)->toBe(50)->and($run->completed_at)->toBeNull();
});

it('keeps a run private to the user who started it', function (string $other) {
    $run = app(StartRun::class)->handle($this->user, $this->workflow);
    $step = $run->steps->first();

    expect(WorkflowRun::visibleTo($this->user)->pluck('id')->all())->toBe([$run->id])
        ->and(WorkflowRun::visibleTo($this->{$other})->exists())->toBeFalse()
        ->and($this->{$other}->can('view', $run))->toBeFalse()
        ->and(fn () => app(CompleteStep::class)->handle($this->{$other}, $step))->toThrow(AuthorizationException::class)
        ->and(fn () => app(ReopenStep::class)->handle($this->{$other}, $step))->toThrow(AuthorizationException::class)
        ->and($step->fresh()->completed_at)->toBeNull();
})->with(['teammate', 'stranger']);

it('closes a workflow and its runs to a user who left the team', function () {
    $workflow = app(CreateWorkflow::class)->handle($this->teammate, $this->team, 'Mine', [['name' => 'Step']]);
    $run = app(StartRun::class)->handle($this->teammate, $workflow);

    $this->team->users()->detach($this->teammate);
    $former = $this->teammate->fresh();

    expect($former->can('view', $run->fresh()))->toBeFalse()
        ->and(WorkflowRun::visibleTo($former)->exists())->toBeFalse()
        ->and($former->can('view', $workflow->fresh()))->toBeFalse()
        ->and(Workflow::visibleTo($former)->exists())->toBeFalse();
});
