<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('enables app visibility for a team', function () {
    $app = GithubApp::create(['id' => 5001, 'name' => 'Proxy App', 'client_id' => 'proxy-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    $this->artisan('synopkghub:app-visibility', [
        'github_app_id' => $app->id,
        'team_id' => $team->id,
    ])->assertSuccessful();

    expect(GithubAppVisibility::where('github_app_id', $app->id)->where('tenant_id', $team->id)->first()?->enabled)->toBeTrue();
});

it('disables app visibility for a team via --off', function () {
    $app = GithubApp::create(['id' => 5002, 'name' => 'Proxy Off App', 'client_id' => 'proxy-off-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $this->artisan('synopkghub:app-visibility', [
        'github_app_id' => $app->id,
        'team_id' => $team->id,
        '--off' => true,
    ])->assertSuccessful();

    expect(GithubAppVisibility::where('github_app_id', $app->id)->where('tenant_id', $team->id)->first()?->enabled)->toBeFalse();
});
