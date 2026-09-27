<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('scopes to tasks not extended by a module', function () {
    $user = User::factory()->withPersonalTeam()->create();
    $teamId = $user->personalTeam()->id;

    $base = Task::create(['name' => 'Base', 'team_id' => $teamId, 'user_id' => $user->id]);
    Task::create([
        'name' => 'Extended',
        'team_id' => $teamId,
        'user_id' => $user->id,
        'taskable_id' => $base->id,
        'taskable_type' => 'Modules\\Skedulr\\Models\\Task',
    ]);

    expect(Task::base()->pluck('name')->all())->toBe(['Base']);
});
