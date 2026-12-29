<?php

use App\Actions\Jetstream\InviteTeamMember;
use App\Actions\Jetstream\SyncJetstreamRoles;
use App\Actions\Jetstream\UpdateTeamName;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Jetstream\Jetstream;

uses(RefreshDatabase::class);

function roleWith(string ...$permissions): Role
{
    return Role::create(['name' => 'helper'])->givePermissionTo(
        collect($permissions)->map(fn ($name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']))
    );
}

it('applies a permission saved by the role screen', function (string $model, string $ability) {
    $record = $model::factory()->create();
    $user = User::factory()->withPersonalTeam()->create();
    setPermissionsTeamId($user->currentTeam->id);

    expect($user->can($ability, $record))->toBeFalse();

    $key = collect(FilamentShield::getResources())->firstWhere('modelFqcn', $model)['permissions'][$ability]['key'];
    $user->assignRole(roleWith($key));

    expect($user->fresh()->can($ability, $record))->toBeTrue();
})->with([Task::class, Team::class, User::class])->with(['update', 'delete']);

it('lets the owner of a team manage it, and no other member', function () {
    Mail::fake();
    $owner = User::factory()->withPersonalTeam()->create();
    $team = $owner->currentTeam;
    $team->users()->attach($member = User::factory()->create(), ['role' => 'editor']);

    app(UpdateTeamName::class)->update($owner, $team, ['name' => 'Renamed']);
    app(InviteTeamMember::class)->invite($owner, $team, 'new@example.com');

    expect($team->fresh()->name)->toBe('Renamed')
        ->and($team->teamInvitations()->count())->toBe(1);

    foreach (['update', 'delete', 'addTeamMember', 'updateTeamMember', 'removeTeamMember'] as $ability) {
        expect($owner->can($ability, $team))->toBeTrue()
            ->and($member->can($ability, $team))->toBeFalse();
    }
});

it('offers the roles named after the team model to team members', function () {
    Role::create(['name' => 'Team editor']);
    Role::create(['name' => 'helper']);

    app(SyncJetstreamRoles::class)->handle();

    expect(array_keys(Jetstream::$roles))->toBe(['Team editor']);
});

it('moves what the old permission names granted to the new ones', function () {
    $role = roleWith('update_task', 'delete_any_team', 'Update:Task', 'page_ApiTokens', 'impersonate_any_user');
    $other = Role::create(['name' => 'other'])->givePermissionTo('update_task');

    (require database_path('migrations/2026_12_29_170000_rename_permissions_to_shield_format.php'))->up();

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['DeleteAny:Team', 'Update:Task', 'View:ApiTokens', 'impersonate_any_user'])
        ->and($other->fresh()->permissions->pluck('name')->all())->toBe(['Update:Task'])
        ->and(Permission::where('name', 'update_task')->exists())->toBeFalse();
});
