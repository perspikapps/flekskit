<?php

use App\Filament\App\Resources\TaskResource\Pages\CreateTask;
use App\Filament\App\Resources\TaskResource\Pages\EditTask;
use App\Filament\App\Resources\TaskResource\Pages\ListTasks;
use App\Models\Task;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->withPersonalTeam()->create()->fresh();
    $this->team = $this->owner->currentTeam;
    $this->member = User::factory()->withPersonalTeam()->create();
    $this->team->users()->attach($this->member, ['role' => 'editor']);
    $this->stranger = User::factory()->withPersonalTeam()->create();

    $this->actingAs($this->owner);
    Filament::setCurrentPanel('app');
    Filament::setTenant($this->team);
});

it('refuses a task for a team or a user outside the own teams', function (Closure $data, string $field) {
    Livewire::test(CreateTask::class)
        ->fillForm(['name' => 'Task', ...$data->call($this)])
        ->call('create')
        ->assertHasFormErrors([$field]);

    expect(Task::count())->toBe(0);
})->with([
    'other team' => [fn () => ['team_id' => $this->stranger->currentTeam->id], 'team_id'],
    'stranger without team' => [fn () => ['user_id' => $this->stranger->id], 'user_id'],
    'stranger in own team' => [fn () => ['team_id' => $this->team->id, 'user_id' => $this->stranger->id], 'user_id'],
]);

it('accepts a task for the own team, assigned to its owner or a member', function (string $assignee) {
    Livewire::test(CreateTask::class)
        ->fillForm(['name' => 'Task', 'team_id' => $this->team->id])
        ->fillForm(['user_id' => $this->{$assignee}->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Task::sole()->user_id)->toBe($this->{$assignee}->id);
})->with(['owner', 'member']);

it('refuses to move tasks to another team in bulk', function () {
    $task = Task::factory()->create(['team_id' => $this->team->id, 'user_id' => $this->owner->id]);

    Livewire::test(ListTasks::class)
        ->selectTableRecords([$task->getKey()])
        ->callAction(TestAction::make('assign_team')->table()->bulk(), ['team_id' => $this->stranger->currentTeam->id])
        ->assertHasFormErrors(['team_id']);

    expect($task->fresh()->team_id)->toBe($this->team->id);
});

it('lets an assignee from outside the team save the task', function () {
    $task = Task::factory()->create(['team_id' => $this->stranger->currentTeam->id, 'user_id' => $this->owner->id]);

    Livewire::test(EditTask::class, ['record' => $task->getKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($task->fresh()->name)->toBe('Renamed');
});

it('shows the tasks of a team to its owner and members only', function () {
    $task = Task::factory()->create(['team_id' => $this->team->id, 'user_id' => $this->member->id]);

    expect(Task::accessibleToUser($this->owner)->count())->toBe(1)
        ->and($this->owner->can('update', $task))->toBeTrue()
        ->and(Task::accessibleToUser($this->member)->count())->toBe(1)
        ->and(Task::accessibleToUser($this->stranger)->count())->toBe(0)
        ->and($this->stranger->can('update', $task))->toBeFalse();
});
