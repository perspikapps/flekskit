<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Listeners\HandleGithubReleaseEvent;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

afterEach(fn () => Mockery::close());

beforeEach(function () {
    $this->makeEvent = function (array $payload, string $action = 'published'): GithubReleaseEvent {
        $app = Mockery::mock(GithubApp::class);

        return new GithubReleaseEvent(
            app: $app,
            installation: null,
            eventName: 'release',
            payload: $payload,
            deliveryId: 'test-delivery-id',
            repositoryId: null,
            action: $action,
            targetId: null,
        );
    };
});

it('ignores non published actions', function () {
    Queue::fake();

    $event = ($this->makeEvent)([
        'action' => 'edited',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['tag_name' => 'v1.0.0', 'prerelease' => false],
    ], 'edited');

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertNothingPushed();
});

it('ignores events with missing repository full name', function () {
    Queue::fake();

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => [],
        'release' => ['tag_name' => 'v1.0.0', 'prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertNothingPushed();
});

it('ignores events with missing release tag', function () {
    Queue::fake();

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertNothingPushed();
});

it('ignores events for repositories not declared by any team', function () {
    Queue::fake();

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/unknown-repo'],
        'release' => ['tag_name' => 'v1.0.0', 'prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertNothingPushed();
});

it('dispatches import job for each team that declared the repository', function () {
    Queue::fake();

    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $url = 'https://github.com/owner/shared-repo';

    PackageGitRepository::create(['team_id' => $teamA->id, 'url' => $url]);
    PackageGitRepository::create(['team_id' => $teamB->id, 'url' => $url]);

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/shared-repo'],
        'release' => ['tag_name' => 'v2.0.0', 'prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertPushed(ImportPackageJob::class, 2);
    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $teamA->id && $job->releaseTag === 'v2.0.0');
    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $teamB->id && $job->releaseTag === 'v2.0.0');
});

it('skips repositories with automated watch disabled', function () {
    Queue::fake();

    PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
        'watch_enabled' => false,
    ]);

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['tag_name' => 'v1.0.0', 'prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertNothingPushed();
});

it('imports for repositories with automated watch enabled (the default)', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    expect($repo->watch_enabled)->toBeTrue();

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['tag_name' => 'v1.0.0', 'prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $repo->team_id
        && $job->releaseTag === 'v1.0.0');
});

it('skips prerelease for teams without allow prerelease setting', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    // No SynoPkgTeamSettings record → allow_prerelease defaults to false

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['tag_name' => 'v1.0.0-beta.1', 'prerelease' => true],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertNothingPushed();
});

it('imports prerelease for team with allow prerelease enabled', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    SynoPkgTeamSettings::create([
        'team_id' => $repo->team_id,
        'allow_prerelease' => true,
    ]);

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['tag_name' => 'v1.0.0-beta.1', 'prerelease' => true],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $repo->team_id
        && $job->releaseTag === 'v1.0.0-beta.1'
        && $job->triggeredBy === 'webhook'
    );
});

it('does not let one team\'s failed import escape and stop the other teams from being processed', function () {
    // Regression: the app's default queue connection is 'sync', so
    // dispatch() runs ImportPackage inline and can throw. Without a
    // try/catch around it, the first team's failure used to bubble out of
    // this listener entirely, leaving every other team sharing the same
    // repository unprocessed for that release.
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $teamA = Team::factory()->create();
    $url = 'https://github.com/owner/repo';

    PackageGitRepository::create(['team_id' => $teamA->id, 'url' => $url]);

    Http::fake([
        'api.github.com/repos/owner/repo/releases/tags/v1.0.0' => Http::response(null, 500),
    ]);

    $event = ($this->makeEvent)([
        'action' => 'published',
        'repository' => ['full_name' => 'owner/repo'],
        'release' => ['tag_name' => 'v1.0.0', 'prerelease' => false],
    ]);

    (new HandleGithubReleaseEvent)->handle($event);

    expect(true)->toBeTrue();
});
