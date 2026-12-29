<?php

use App\Models\Task;
use App\Models\Team;
use App\Models\User;

if (! browserReady()) {
    return;
}

beforeEach(function () {
    $this->seed();

    $this->user = User::factory()->withPersonalTeam()->create(['name' => 'Ada Martin', 'email' => 'ada@example.com']);
    $this->team = $this->user->currentTeam;
    $this->task = Task::factory()->create([
        'name' => 'Prepare the release',
        'description' => 'Check the notes and tag the version.',
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);
});

it('shows the team screens', function (string $path, string $text, string $name) {
    $url = '/app/'.$this->team->getKey().str_replace('{task}', $this->task->getKey(), $path);

    capture(visit($url)->assertSee($text), $name);
})->with([
    'tasks' => ['/tasks', 'Prepare the release', 'core-tasks'],
    'task' => ['/tasks/{task}', 'Task Information', 'core-task'],
    'edit task' => ['/tasks/{task}/edit', 'Task Information', 'core-task-edit'],
    'profile' => ['/edit-profile', 'Profile', 'core-profile'],
    'api tokens' => ['/api-tokens', 'API Token', 'core-api-tokens'],
]);

it('shows the team settings to its owner', function () {
    capture(visit('/app/'.$this->team->getKey().'/profile')->assertSee('Team Settings')->assertSee('Add Team Member'), 'core-team-settings');
});

it('creates a team from the form', function () {
    $page = visit('/app/new')->assertSee('Create Team')->fill('[id="form.name"]', 'Night shift');

    capture($page, 'core-team-create');

    $page->click('.fi-simple-page .fi-btn')->assertSee('Night shift');

    expect($this->user->fresh()->ownsTeam(Team::firstWhere('name', 'Night shift')))->toBeTrue();
});

it('creates a task from the form', function () {
    $page = visit('/app/'.$this->team->getKey().'/tasks/create')
        ->fill('[id="form.name"]', 'Call the supplier');

    capture($page, 'core-task-create');

    $page->click('#key-bindings-1')->assertSee('Task created successfully');

    expect(Task::where('name', 'Call the supplier')->exists())->toBeTrue();
});
