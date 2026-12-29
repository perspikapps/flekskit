<?php

use App\Actions\Fortify\GuardRegistration;
use App\Actions\Fortify\StartFirstUserWindow;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->marker = storage_path(StartFirstUserWindow::MARKER);
    @unlink($this->marker);
});

afterEach(fn () => @unlink($this->marker));

it('leaves registration open outside production', function () {
    User::factory()->create();

    expect(app(GuardRegistration::class)->handle('anyone@example.com'))->toBeNull();
});

it('allows the root user inside the first-boot window and refuses it afterwards', function () {
    $this->app['env'] = 'production';
    config(['app.first_user_window' => 10]);

    app(StartFirstUserWindow::class)->handle();
    expect($this->marker)->toBeFile()
        ->and(app(GuardRegistration::class)->handle('root@example.com'))->toBeNull();

    touch($this->marker, time() - 11 * 60);
    expect(app(GuardRegistration::class)->handle('root@example.com'))->toContain('admin:reset');

    config(['app.first_user_window' => 0]);
    expect(app(GuardRegistration::class)->handle('root@example.com'))->toBeNull();
});

it('starts the window on first registration when the boot marker is missing', function () {
    $this->app['env'] = 'production';
    config(['app.first_user_window' => 10]);

    expect(app(GuardRegistration::class)->handle('root@example.com'))->toBeNull()
        ->and($this->marker)->toBeFile();
});

it('never registers through the Fortify address, which skips these rules', function () {
    $this->post('/register', ['email' => 'stranger@example.com'])->assertRedirect('/app/register');
});

it('limits production registration to invited people when the site asks for it', function () {
    $this->app['env'] = 'production';
    User::factory()->withPersonalTeam()->create();

    expect(app(GuardRegistration::class)->handle('stranger@example.com'))->toBeNull();

    config(['app.invite_only' => true]);

    expect(app(GuardRegistration::class)->handle('stranger@example.com'))->not->toBeNull();

    TeamInvitation::forceCreate([
        'team_id' => Team::first()->id,
        'email' => 'invited@example.com',
        'role' => 'editor',
    ]);

    expect(app(GuardRegistration::class)->handle('invited@example.com'))->toBeNull();
});

it('creates the root user from admin:reset on an empty instance', function () {
    config(['filament-shield.super_admin.assign_to_first_user' => false]);

    $this->artisan('admin:reset', ['--email' => 'root@example.com', '--verify' => true])
        ->expectsOutputToContain('Admin user created')
        ->assertSuccessful();

    $user = User::where('email', 'root@example.com')->first();

    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->is_admin)->toBeTrue()
        ->and($user->personalTeam())->not->toBeNull();
});

it('reports validation errors when admin:reset cannot create the root user', function () {
    $this->artisan('admin:reset', ['--email' => 'not-an-email'])
        ->expectsOutputToContain('email')
        ->assertFailed();

    expect(User::count())->toBe(0);
});

it('resets the admin password when the admin already exists', function () {
    $admin = User::factory()->create(['id' => 1]);
    $hash = $admin->password;

    $this->artisan('admin:reset')
        ->expectsOutputToContain('Admin credentials reset successfully')
        ->assertSuccessful();

    expect($admin->fresh()->password)->not->toBe($hash);
});
