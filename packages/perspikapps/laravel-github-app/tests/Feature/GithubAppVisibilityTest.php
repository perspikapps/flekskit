<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Perspikapps\LaravelGithubApp\Actions\SyncGithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

// ---------------------------------------------------------------------------
// GithubAppVisibility model
// ---------------------------------------------------------------------------

it('creates a visibility record linked to an app and a tenant', function () {
    $app = GithubApp::create(['id' => 3001, 'name' => 'Visibility App', 'client_id' => 'vis-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create(['name' => 'Test Team']);

    $visibility = GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    expect($visibility->github_app_id)->toBe($app->id)
        ->and($visibility->tenant_type)->toBe((new Team)->getMorphClass())
        ->and($visibility->tenant_id)->toBe($team->id)
        ->and($visibility->enabled)->toBeTrue();
});

it('resolves the githubApp relation', function () {
    $app = GithubApp::create(['id' => 3002, 'name' => 'Rel App', 'client_id' => 'rel-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    $visibility = GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    expect($visibility->githubApp->id)->toBe($app->id);
});

it('resolves the polymorphic tenant relation', function () {
    $app = GithubApp::create(['id' => 3003, 'name' => 'Poly App', 'client_id' => 'poly-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create(['name' => 'Poly Team']);

    $visibility = GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => false,
    ]);

    expect($visibility->tenant->id)->toBe($team->id)
        ->and($visibility->tenant->name)->toBe('Poly Team');
});

// ---------------------------------------------------------------------------
// GithubApp cascade delete
// ---------------------------------------------------------------------------

it('deletes visibility records when the parent app is deleted', function () {
    $app = GithubApp::create(['id' => 3010, 'name' => 'Cascade App', 'client_id' => 'cas-app-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    expect(GithubAppVisibility::where('github_app_id', $app->id)->count())->toBe(1);

    $app->delete();

    expect(GithubAppVisibility::where('github_app_id', $app->id)->count())->toBe(0);
});

// ---------------------------------------------------------------------------
// GithubApp::scopeVisibleForTenant
// ---------------------------------------------------------------------------

it('returns apps with enabled visibility for the given tenant', function () {
    $appA = GithubApp::create(['id' => 4001, 'name' => 'App A', 'client_id' => 'scope-a', 'client_secret' => 'sec']);
    $appB = GithubApp::create(['id' => 4002, 'name' => 'App B', 'client_id' => 'scope-b', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $appA->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $ids = GithubApp::visibleForTenant($team)->pluck('id')->all();

    expect($ids)->toContain($appA->id)
        ->and($ids)->not->toContain($appB->id);
});

it('excludes apps with disabled visibility record for the tenant', function () {
    $app = GithubApp::create(['id' => 4010, 'name' => 'Disabled App', 'client_id' => 'dis-app', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => false,
    ]);

    $ids = GithubApp::visibleForTenant($team)->pluck('id')->all();

    expect($ids)->not->toContain($app->id);
});

it('excludes apps with no visibility record (opt-in default)', function () {
    $app = GithubApp::create(['id' => 4020, 'name' => 'No Record App', 'client_id' => 'no-rec', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    $ids = GithubApp::visibleForTenant($team)->pluck('id')->all();

    expect($ids)->not->toContain($app->id);
});

it('scopes by tenant — visibility in tenant A does not bleed into tenant B', function () {
    $app = GithubApp::create(['id' => 4030, 'name' => 'Team App', 'client_id' => 'team-app', 'client_secret' => 'sec']);
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $teamA->id,
        'enabled' => true,
    ]);

    expect(GithubApp::visibleForTenant($teamA)->pluck('id')->all())->toContain($app->id);
    expect(GithubApp::visibleForTenant($teamB)->pluck('id')->all())->not->toContain($app->id);
});

it('is chainable with other GithubApp scopes', function () {
    $app = GithubApp::create(['id' => 4040, 'name' => 'Chain App', 'client_id' => 'chain-app', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    // Chain with where() — should still return the visible app
    $result = GithubApp::visibleForTenant($team)->where('name', 'Chain App')->first();

    expect($result?->id)->toBe($app->id);
});

// ---------------------------------------------------------------------------
// GithubTarget::scopeVisibleForTenant (Org-type)
// ---------------------------------------------------------------------------

it('returns org-type targets connected in the tenant while the app is enabled', function () {
    $app = GithubApp::create(['id' => 5001, 'name' => 'Org App', 'client_id' => 'org-app', 'client_secret' => 'sec']);
    $team = Team::factory()->create();
    $user = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $team->users()->attach($user, ['role' => 'editor']);

    $target = GithubTarget::create([
        'id' => 9001,
        'app_id' => $app->id,
        'owner_id' => $user->id,
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
        'github_target_type' => 'organization',
        'github_target_login' => 'my-org',
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $ids = GithubTarget::visibleForTenant($team)->pluck('id')->all();

    expect($ids)->toContain($target->id);
});

it('hides org-type targets when the app visibility is disabled for the tenant', function () {
    $app = GithubApp::create(['id' => 5002, 'name' => 'Hidden Org App', 'client_id' => 'hid-org-app', 'client_secret' => 'sec']);
    $team = Team::factory()->create();
    $user = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $team->users()->attach($user, ['role' => 'editor']);

    $target = GithubTarget::create([
        'id' => 9002,
        'app_id' => $app->id,
        'owner_id' => $user->id,
        'github_target_type' => 'organization',
        'github_target_login' => 'hidden-org',
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => false,
    ]);

    $ids = GithubTarget::visibleForTenant($team)->pluck('id')->all();

    expect($ids)->not->toContain($target->id);
});

// ---------------------------------------------------------------------------
// GithubTarget::scopeVisibleForTenant (User-type)
// ---------------------------------------------------------------------------

it('returns user-type targets connected in the tenant while the app is enabled', function () {
    $app = GithubApp::create(['id' => 6001, 'name' => 'User App', 'client_id' => 'usr-app', 'client_secret' => 'sec']);
    $user = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $team = Team::factory()->create();

    // Add the user to the team
    $team->users()->attach($user, ['role' => 'editor']);

    $target = GithubTarget::create([
        'id' => 9010,
        'app_id' => $app->id,
        'owner_id' => $user->id,
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
        'github_target_type' => 'user',
        'github_target_login' => $user->name,
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $ids = GithubTarget::visibleForTenant($team)->pluck('id')->all();

    expect($ids)->toContain($target->id);
});

it('hides user-type targets when the owner is not a member of the tenant', function () {
    $app = GithubApp::create(['id' => 6002, 'name' => 'Other User App', 'client_id' => 'oth-usr-app', 'client_secret' => 'sec']);
    $user = User::factory()->withPersonalTeam()->create(['is_admin' => false]);
    $otherTeam = Team::factory()->create();

    // User is NOT added to otherTeam
    $target = GithubTarget::create([
        'id' => 9011,
        'app_id' => $app->id,
        'owner_id' => $user->id,
        'github_target_type' => 'user',
        'github_target_login' => $user->name,
        'tenant_type' => $otherTeam->getMorphClass(),
        'tenant_id' => $otherTeam->id,
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $otherTeam->id,
        'enabled' => true,
    ]);

    $ids = GithubTarget::visibleForTenant($otherTeam)->pluck('id')->all();

    expect($ids)->not->toContain($target->id);
});

// ---------------------------------------------------------------------------
// SyncGithubAppVisibility action
// ---------------------------------------------------------------------------

it('creates visibility records for apps with visibility=public', function () {
    $app = GithubApp::create(['id' => 7001, 'name' => 'Public App', 'client_id' => 'pub-sync-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    config(['github-app.app' => [
        'myapp' => [
            'name' => 'Public App',
            'client_id' => 'pub-sync-1',
            'visibility' => 'public',
        ],
    ]]);
    config(['github-app.tenant_model' => Team::class]);

    app(SyncGithubAppVisibility::class)->handle();

    expect(GithubAppVisibility::where('github_app_id', $app->id)
        ->where('tenant_id', $team->id)
        ->where('enabled', true)
        ->exists()
    )->toBeTrue();
});

it('skips apps without visibility=public', function () {
    $app = GithubApp::create(['id' => 7002, 'name' => 'Private App', 'client_id' => 'prv-sync-1', 'client_secret' => 'sec']);
    Team::factory()->create();

    config(['github-app.app' => [
        'myapp' => [
            'name' => 'Private App',
            'client_id' => 'prv-sync-1',
            'visibility' => 'private',
        ],
    ]]);
    config(['github-app.tenant_model' => Team::class]);

    $results = app(SyncGithubAppVisibility::class)->handle();

    expect($results['skipped'])->toBeGreaterThan(0)
        ->and(GithubAppVisibility::where('github_app_id', $app->id)->count())->toBe(0);
});

it('upserts existing visibility records rather than duplicating them', function () {
    $app = GithubApp::create(['id' => 7003, 'name' => 'Upsert App', 'client_id' => 'ups-sync-1', 'client_secret' => 'sec']);
    $team = Team::factory()->create();

    // Pre-create a disabled record
    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => (new Team)->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => false,
    ]);

    config(['github-app.app' => [
        'myapp' => ['name' => 'Upsert App', 'client_id' => 'ups-sync-1', 'visibility' => 'public'],
    ]]);
    config(['github-app.tenant_model' => Team::class]);

    app(SyncGithubAppVisibility::class)->handle();

    $records = GithubAppVisibility::where('github_app_id', $app->id)->get();

    // Should have exactly one record (updated, not duplicated)
    expect($records)->toHaveCount(1)
        ->and($records->first()->enabled)->toBeTrue();
});

it('gracefully skips when no tenant model is configured', function () {
    config(['github-app.tenant_model' => null]);

    $results = app(SyncGithubAppVisibility::class)->handle();

    expect($results)->toMatchArray(['created' => 0, 'updated' => 0, 'skipped' => 0]);
});

it('gracefully skips when no tenants exist in the database', function () {
    $app = GithubApp::create(['id' => 7004, 'name' => 'No Tenants App', 'client_id' => 'no-ten-1', 'client_secret' => 'sec']);

    config(['github-app.app' => [
        'myapp' => ['name' => 'No Tenants App', 'client_id' => 'no-ten-1', 'visibility' => 'public'],
    ]]);
    config(['github-app.tenant_model' => Team::class]);

    // No teams exist — all existing teams were created in other tests but
    // RefreshDatabase isolates state, so Team::count() == 0 here.
    $results = app(SyncGithubAppVisibility::class)->handle();

    expect($results)->toMatchArray(['created' => 0, 'updated' => 0, 'skipped' => 0]);
});

it('runs the setup-visibility artisan command', function () {
    config(['github-app.tenant_model' => null]);

    $this->artisan('github-app:setup-visibility')->assertSuccessful();
});
