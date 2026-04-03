<?php

use App\Livewire\Profile\TransferSuperAdminForm;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features as FortifyFeatures;
use Laravel\Jetstream\Features as JetstreamFeatures;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Laravel\Jetstream\Jetstream;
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

// ─── First-user registration ────────────────────────────────────────────────

it('assigns super-admin role to the first registered user', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    createSuperAdminRole();

    $this->post('/register', [
        'name' => 'First User',
        'email' => 'first@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ]);

    $user = User::where('email', 'first@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole(superAdminRoleName()))->toBeTrue();
});

it('does not assign super-admin role to subsequent registered users', function () {
    if (! FortifyFeatures::enabled(FortifyFeatures::registration())) {
        $this->markTestSkipped('Registration support is not enabled.');
    }

    createSuperAdminRole();

    // First user
    $this->post('/register', [
        'name' => 'First User',
        'email' => 'first@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ]);

    auth()->logout();

    // Second user
    $this->post('/register', [
        'name' => 'Second User',
        'email' => 'second@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ]);

    $secondUser = User::where('email', 'second@example.com')->first();

    expect($secondUser)->not->toBeNull()
        ->and($secondUser->hasRole(superAdminRoleName()))->toBeFalse();
});

// ─── Transfer super-admin form ───────────────────────────────────────────────

it('renders the transfer super-admin form for a super-admin', function () {
    $superAdminRole = createSuperAdminRole();

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $this->actingAs($superAdmin);

    Livewire::test(TransferSuperAdminForm::class)
        ->assertStatus(200);
});

it('transfers super-admin role to the selected user', function () {
    $superAdminRole = createSuperAdminRole();

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $newAdmin = User::factory()->create();

    $this->actingAs($superAdmin);

    Livewire::test(TransferSuperAdminForm::class)
        ->set('selectedUserId', $newAdmin->id)
        ->call('confirmTransfer')
        ->assertSet('confirmingTransfer', true)
        ->call('transfer');

    expect($newAdmin->fresh()->hasRole(superAdminRoleName()))->toBeTrue()
        ->and($superAdmin->fresh()->hasRole(superAdminRoleName()))->toBeFalse();
});

it('requires a user to be selected before transferring', function () {
    $superAdminRole = createSuperAdminRole();

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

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

    $superAdminRole = createSuperAdminRole();

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $this->actingAs($superAdmin);

    Livewire::test(DeleteUserForm::class)
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors(['password']);

    expect($superAdmin->fresh())->not->toBeNull();
});
