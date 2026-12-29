<?php

use App\Models\Role;
use App\Models\Task;
use App\Models\User;

if (! browserReady()) {
    return;
}

beforeEach(function () {
    $this->seed();

    $this->admin = User::factory()->withPersonalTeam()->create(['name' => 'Ada Martin', 'email' => 'ada@example.com', 'is_admin' => true]);
    setPermissionsTeamId($this->admin->currentTeam->id);
    $this->admin->assignRole(config('filament-shield.super_admin.name'));
    $this->task = Task::factory()->create([
        'name' => 'Prepare the release',
        'team_id' => $this->admin->currentTeam->id,
        'user_id' => $this->admin->id,
    ]);
});

it('shows the administration screens', function (string $path, string $text, string $name) {
    $url = '/admin'.strtr($path, [
        '{user}' => $this->admin->getKey(),
        '{team}' => $this->admin->currentTeam->getKey(),
        '{task}' => $this->task->getKey(),
        '{role}' => Role::first()->getKey(),
    ]);

    $this->actingAs($this->admin);

    capture(visit($url)->assertPathBeginsWith('/admin')->assertSee($text), $name);
})->with([
    'dashboard' => ['', 'Dashboard', 'core-admin-dashboard'],
    'users' => ['/users', 'Ada Martin', 'core-admin-users'],
    'user' => ['/users/{user}', 'ada@example.com', 'core-admin-user'],
    'create user' => ['/users/create', 'Create', 'core-admin-user-create'],
    'edit user' => ['/users/{user}/edit', 'Edit', 'core-admin-user-edit'],
    'teams' => ['/teams', 'Ada Martin', 'core-admin-teams'],
    'team' => ['/teams/{team}', 'Ada Martin', 'core-admin-team'],
    'create team' => ['/teams/create', 'Create', 'core-admin-team-create'],
    'edit team' => ['/teams/{team}/edit', 'Edit', 'core-admin-team-edit'],
    'tasks' => ['/tasks', 'Prepare the release', 'core-admin-tasks'],
    'task' => ['/tasks/{task}', 'Task', 'core-admin-task'],
    'edit task' => ['/tasks/{task}/edit', 'Edit', 'core-admin-task-edit'],
    'roles' => ['/roles', 'Role', 'core-admin-roles'],
    'role' => ['/roles/{role}', 'Role', 'core-admin-role'],
    'create role' => ['/roles/create', 'Create', 'core-admin-role-create'],
    'edit role' => ['/roles/{role}/edit', 'Edit', 'core-admin-role-edit'],
]);

it('refuses other users', function () {
    $this->actingAs(User::factory()->withPersonalTeam()->create());

    visit('/admin')->assertSee('Forbidden');
});
