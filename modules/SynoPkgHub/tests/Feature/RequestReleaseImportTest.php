<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\SynoPkgHub\Actions\RequestReleaseImport;
use Modules\SynoPkgHub\Jobs\ImportReleaseJob;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\SynoPkgTeamSettings;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('dispatches the import job when watch is enabled and the release is not a prerelease', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => true]);

    $queued = (new RequestReleaseImport)->handle($repo, 'v1.0.0', 'webhook', ['prerelease' => false]);

    expect($queued)->toBeTrue();
    Queue::assertPushed(ImportReleaseJob::class, fn ($job) => $job->repositoryId === $repo->id
        && $job->releaseTag === 'v1.0.0'
        && $job->triggeredBy === 'webhook');
});

it('does not dispatch when watch is disabled and the gate is not bypassed', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => false]);

    $queued = (new RequestReleaseImport)->handle($repo, 'v1.0.0', 'webhook');

    expect($queued)->toBeFalse();
    Queue::assertNothingPushed();
});

it('dispatches despite watch being disabled when the watch gate is bypassed', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => false]);

    $queued = (new RequestReleaseImport)->handle($repo, 'v1.0.0', 'manual', bypassWatchGate: true);

    expect($queued)->toBeTrue();
    Queue::assertPushed(ImportReleaseJob::class);
});

it('does not dispatch a prerelease for a team without allow_prerelease and the gate is not bypassed', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => true]);

    $queued = (new RequestReleaseImport)->handle($repo, 'v1.0.0-beta.1', 'webhook', ['prerelease' => true]);

    expect($queued)->toBeFalse();
    Queue::assertNothingPushed();
});

it('dispatches a prerelease for a team with allow_prerelease enabled', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => true]);
    SynoPkgTeamSettings::create(['team_id' => $repo->team_id, 'allow_prerelease' => true]);

    $queued = (new RequestReleaseImport)->handle($repo, 'v1.0.0-beta.1', 'webhook', ['prerelease' => true]);

    expect($queued)->toBeTrue();
    Queue::assertPushed(ImportReleaseJob::class);
});

it('dispatches a prerelease despite no allow_prerelease setting when the prerelease gate is bypassed', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => true]);

    $queued = (new RequestReleaseImport)->handle(
        $repo,
        'v1.0.0-beta.1',
        'manual',
        ['prerelease' => true],
        bypassPrereleaseGate: true,
    );

    expect($queued)->toBeTrue();
    Queue::assertPushed(ImportReleaseJob::class);
});

it('does not gate on prerelease when no release payload is supplied', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['watch_enabled' => true]);

    $queued = (new RequestReleaseImport)->handle($repo, 'v1.0.0', 'manual');

    expect($queued)->toBeTrue();
    Queue::assertPushed(ImportReleaseJob::class);
});
