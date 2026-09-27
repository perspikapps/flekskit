<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('only lets admins access the admin panel', function () {
    $admin = User::factory()->make(['is_admin' => true]);
    $user = User::factory()->make(['is_admin' => false]);

    expect($admin->canAccessPanel(Filament::getPanel('admin')))->toBeTrue()
        ->and($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and($user->canAccessPanel(Filament::getPanel('app')))->toBeTrue();
});

it('sends guests away from the admin panel', function () {
    $this->get('/admin')->assertRedirect();

    expect(auth()->check())->toBeFalse();
});

it('forbids non-admin users from the admin panel', function () {
    $user = User::factory()->withPersonalTeam()->create(['is_admin' => false]);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('lets admins open the admin panel', function () {
    $admin = User::factory()->withPersonalTeam()->create(['is_admin' => true]);

    $this->actingAs($admin)->get('/admin')->assertOk();
});
