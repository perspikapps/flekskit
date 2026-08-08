<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

// ---------------------------------------------------------------------------
// SetGithubAppVisibility action
// ---------------------------------------------------------------------------

it('creates an enabled visibility record for an app and tenant', function () {
    $app = GithubApp::create(['id' => 4001, 'name' => 'Set Vis App', 'client_id' => 'set-vis-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    $visibility = (new SetGithubAppVisibility)->handle($app->id, $team, true);

    expect($visibility->github_app_id)->toBe($app->id)
        ->and($visibility->tenant_type)->toBe($team->getMorphClass())
        ->and($visibility->tenant_id)->toBe($team->id)
        ->and($visibility->enabled)->toBeTrue();
});

it('updates an existing visibility record instead of duplicating it', function () {
    $app = GithubApp::create(['id' => 4002, 'name' => 'Set Vis App 2', 'client_id' => 'set-vis-2', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    (new SetGithubAppVisibility)->handle($app->id, $team, true);
    (new SetGithubAppVisibility)->handle($app->id, $team, false);

    expect(GithubAppVisibility::where('github_app_id', $app->id)->count())->toBe(1)
        ->and(GithubAppVisibility::where('github_app_id', $app->id)->first()->enabled)->toBeFalse();
});

// ---------------------------------------------------------------------------
// github-app:set-visibility command
// ---------------------------------------------------------------------------

it('enables visibility via the artisan command', function () {
    $app = GithubApp::create(['id' => 4003, 'name' => 'Command App', 'client_id' => 'cmd-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    $this->artisan('github-app:set-visibility', [
        'github_app_id' => $app->id,
        'tenant_id' => $team->id,
    ])->assertSuccessful();

    expect(GithubAppVisibility::where('github_app_id', $app->id)->where('tenant_id', $team->id)->first()?->enabled)->toBeTrue();
});

it('disables visibility via the --off flag', function () {
    $app = GithubApp::create(['id' => 4004, 'name' => 'Off App', 'client_id' => 'off-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $this->artisan('github-app:set-visibility', [
        'github_app_id' => $app->id,
        'tenant_id' => $team->id,
        '--off' => true,
    ])->assertSuccessful();

    expect(GithubAppVisibility::where('github_app_id', $app->id)->where('tenant_id', $team->id)->first()?->enabled)->toBeFalse();
});

it('fails when the GitHub App does not exist', function () {
    $team = Team::factory()->create();

    $this->artisan('github-app:set-visibility', [
        'github_app_id' => 999999,
        'tenant_id' => $team->id,
    ])->assertFailed();
});

it('fails when the tenant does not exist', function () {
    $app = GithubApp::create(['id' => 4005, 'name' => 'No Tenant App', 'client_id' => 'no-tenant-1', 'client_secret' => 'sec']);

    $this->artisan('github-app:set-visibility', [
        'github_app_id' => $app->id,
        'tenant_id' => 999999,
    ])->assertFailed();
});
