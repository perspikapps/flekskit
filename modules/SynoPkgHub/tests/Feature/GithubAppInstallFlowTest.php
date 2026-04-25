<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Modules\SynoPkgHub\Listeners\LinkInstallationToTeam;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('has contents:read permission and release event in config', function () {
    $config = config('github-app.app.synopkghub');

    expect($config)->not->toBeNull()
        ->and($config['permissions'])->toBe(['contents' => 'read'])
        ->and($config['events'])->toBe(['release']);
});

it('github_app_installs table has installation_id column', function () {
    expect(\Illuminate\Support\Facades\Schema::hasColumn(
        config('github-app.table_names.installs', 'github_app_installs'),
        'installation_id'
    ))->toBeTrue();
});

it('GithubAppInstall model accepts installation_id in fillable', function () {
    $app = GithubApp::create([
        'name' => 'SynoPkgHub Test App',
        'client_id' => 'test-client-id',
        'client_secret' => 'test-client-secret',
    ]);

    $install = GithubAppInstall::create([
        'app_id' => $app->id,
        'installation_id' => 98765,
        'status' => 'active',
        'installed_at' => Date::now(),
    ]);

    expect($install->installation_id)->toBe(98765);
});

it('GithubApp model exposes installations() relationship', function () {
    $app = GithubApp::create([
        'name' => 'SynoPkgHub Test App',
        'client_id' => 'test-client-id-2',
        'client_secret' => 'test-secret',
    ]);

    GithubAppInstall::create([
        'app_id' => $app->id,
        'installation_id' => 11111,
        'status' => 'active',
        'installed_at' => Date::now(),
    ]);

    expect($app->installations()->count())->toBe(1);
});

it('LinkInstallationToTeam listener links installation to team on install webhook', function () {
    $team = \App\Models\Team::factory()->create();

    $app = GithubApp::create([
        'name' => 'SynoPkgHub Test App',
        'client_id' => 'test-client-id-3',
        'client_secret' => 'test-secret',
    ]);

    // Simulate an existing OAuth install linked to the team
    $oauthInstall = GithubAppInstall::create([
        'app_id' => $app->id,
        'tenant_id' => $team->id,
        'user_id' => 1,
        'status' => 'active',
        'installed_at' => Date::now(),
    ]);

    // Simulate a new install record created by the webhook handler (no tenant_id yet)
    $webhookInstall = GithubAppInstall::create([
        'app_id' => $app->id,
        'installation_id' => 55555,
        'tenant_id' => null,
        'status' => 'active',
        'installed_at' => Date::now(),
    ]);

    $event = new GithubAppInstallEvent(
        $app,
        $webhookInstall,
        'installation',
        [
            'action' => 'created',
            'installation' => [
                'id' => 55555,
                'account' => ['type' => 'User', 'id' => 999],
            ],
        ]
    );

    (new LinkInstallationToTeam)->handle($event);

    expect($webhookInstall->fresh()->tenant_id)->toBe($team->id);
});

it('LinkInstallationToTeam listener does not overwrite existing tenant_id', function () {
    $teamA = \App\Models\Team::factory()->create();
    $teamB = \App\Models\Team::factory()->create();

    $app = GithubApp::create([
        'name' => 'SynoPkgHub Test App',
        'client_id' => 'test-client-id-4',
        'client_secret' => 'test-secret',
    ]);

    // An install that already has a team linked
    $install = GithubAppInstall::create([
        'app_id' => $app->id,
        'installation_id' => 77777,
        'tenant_id' => $teamA->id,
        'status' => 'active',
        'installed_at' => Date::now(),
    ]);

    // A sibling install for team B
    GithubAppInstall::create([
        'app_id' => $app->id,
        'tenant_id' => $teamB->id,
        'user_id' => 1,
        'status' => 'active',
        'installed_at' => Date::now(),
    ]);

    $event = new GithubAppInstallEvent(
        $app,
        $install,
        'installation',
        [
            'action' => 'created',
            'installation' => ['id' => 77777, 'account' => ['type' => 'User', 'id' => 1]],
        ]
    );

    (new LinkInstallationToTeam)->handle($event);

    // tenant_id must not have changed
    expect($install->fresh()->tenant_id)->toBe($teamA->id);
});
