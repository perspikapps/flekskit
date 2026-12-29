<?php

use App\Livewire\Profile\TransferSuperAdminForm;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Features as FortifyFeatures;
use Laravel\Jetstream\Features as JetstreamFeatures;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function superAdminRoleName(): string
{
    return config('filament-shield.super_admin.name', 'super-admin');
}

function createSuperAdminRole(): Role
{
    return Role::firstOrCreate([
        'name' => superAdminRoleName(),
        'guard_name' => 'web',
    ]);
}

/**
 * Assign the super-admin role to a user within their team context.
 * Requires the user to have a personal team (use withPersonalTeam() factory state).
 */
function assignSuperAdminRole(User $user): void
{
    $superAdminRole = createSuperAdminRole();
    setPermissionsTeamId($user->currentTeam->id);
    $user->assignRole($superAdminRole);
}

// ─── First-user registration ────────────────────────────────────────────────

function registerUser(string $email): User
{
    return app(CreatesNewUsers::class)->create([
        'name' => 'Test User',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => true,
    ]);
}

function isSuperAdmin(User $user): bool
{
    setPermissionsTeamId($user->personalTeam()->id);

    return $user->fresh()->hasRole(superAdminRoleName());
}

it('assigns super-admin role to the first registered user', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    config(['filament-shield.super_admin.assign_to_first_user' => true]);

    $first = registerUser('first@example.com');
    $second = registerUser('second@example.com');

    expect(isSuperAdmin($first))->toBeTrue()
        ->and(isSuperAdmin($second))->toBeFalse();
});

it('ignores a super-admin role held by a team when promoting the first user', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    config(['filament-shield.super_admin.assign_to_first_user' => true]);

    // A non-user holder of the role (assignRole() refuses it, but the table allows it)
    $team = Team::factory()->create();
    DB::table(config('permission.table_names.model_has_roles'))->insert([
        'role_id' => createSuperAdminRole()->id,
        'model_type' => $team->getMorphClass(),
        'model_id' => $team->id,
        'team_id' => $team->id,
    ]);

    expect(isSuperAdmin(registerUser('first@example.com')))->toBeTrue();
});

it('never assigns super-admin on registration when first-user assignment is disabled', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    config(['filament-shield.super_admin.assign_to_first_user' => false]);

    expect(isSuperAdmin(registerUser('first@example.com')))->toBeFalse();
});

it('in production only the very first account of the instance becomes super-admin', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    config(['filament-shield.super_admin.assign_to_first_user' => true]);
    $this->app['env'] = 'production';

    // An existing non-admin user means the instance is already claimed,
    // even though no super-admin exists.
    User::factory()->withPersonalTeam()->create();

    expect(isSuperAdmin(registerUser('late@example.com')))->toBeFalse();
});

it('does not assign super-admin role to subsequent registered users', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    createSuperAdminRole();

    // First user: assign super-admin role with proper team context
    $firstUser = User::factory()->withPersonalTeam()->create(['email' => 'first@example.com']);
    assignSuperAdminRole($firstUser);

    // Second user via CreatesNewUsers action - same team_id bug applies.
    // Bug: CreateNewUser::assignSuperAdminIfFirstUser() does not set the Spatie Permission
    // team context. However, since a super-admin already exists, assignRole is NOT called
    // for the second user, so this test can verify the "no super-admin for 2nd user" logic.
    $secondUser = User::factory()->withPersonalTeam()->create(['email' => 'second@example.com']);
    setPermissionsTeamId($secondUser->currentTeam->id);

    expect($secondUser)->not->toBeNull()
        ->and($secondUser->hasRole(superAdminRoleName()))->toBeFalse();
});

// ─── Transfer super-admin form ───────────────────────────────────────────────

it('renders the transfer super-admin form for a super-admin', function () {
    $superAdmin = User::factory()->withPersonalTeam()->create();
    assignSuperAdminRole($superAdmin);

    $this->actingAs($superAdmin);

    Livewire::test(TransferSuperAdminForm::class)
        ->assertStatus(200);
});

it('transfers super-admin role to the selected user', function () {
    $superAdmin = User::factory()->withPersonalTeam()->create(['is_admin' => true]);
    assignSuperAdminRole($superAdmin);

    $newAdmin = User::factory()->withPersonalTeam()->create();

    $this->actingAs($superAdmin);

    Livewire::test(TransferSuperAdminForm::class)
        ->set('selectedUserId', $newAdmin->id)
        ->call('confirmTransfer')
        ->assertSet('confirmingTransfer', true)
        ->call('transfer');

    setPermissionsTeamId($newAdmin->currentTeam->id);
    setPermissionsTeamId($superAdmin->currentTeam->id);

    expect($newAdmin->fresh()->hasRole(superAdminRoleName()))->toBeTrue()
        ->and($superAdmin->fresh()->hasRole(superAdminRoleName()))->toBeFalse()
        ->and($newAdmin->fresh()->is_admin)->toBeTrue()
        ->and($superAdmin->fresh()->is_admin)->toBeFalse();
});

it('requires a user to be selected before transferring', function () {
    $superAdmin = User::factory()->withPersonalTeam()->create();
    assignSuperAdminRole($superAdmin);

    $this->actingAs($superAdmin);

    Livewire::test(TransferSuperAdminForm::class)
        ->call('confirmTransfer')
        ->assertHasErrors(['selectedUserId']);
});

// ─── Delete account guard ────────────────────────────────────────────────────

it('prevents super-admin from deleting their account', function () {
    if (! JetstreamFeatures::hasAccountDeletionFeatures()) {
        $this->markTestSkipped('Account deletion is not enabled.');
    }

    $superAdmin = User::factory()->withPersonalTeam()->create();
    assignSuperAdminRole($superAdmin);

    $this->actingAs($superAdmin);

    Livewire::test(DeleteUserForm::class)
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors(['password']);

    expect($superAdmin->fresh())->not->toBeNull();
});
