<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\SynoPkgHub\Actions\SyncRepositoryReleases;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('dispatches an import job for each release tag not yet imported', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0'],
            ['tag_name' => 'v1.1.0'],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(2)
        ->and($result['missing_tags'])->toBe(['v1.0.0', 'v1.1.0']);

    Queue::assertPushed(ImportPackageJob::class, 2);
    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $repo->team_id
        && $job->releaseTag === 'v1.0.0'
        && $job->repositoryUrl === $repo->url
        && $job->triggeredBy === 'manual');
});

it('does not dispatch a job for a release tag already imported', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    $package = Package::create([
        'github_repository_id' => $repo->id,
        'name' => 'owner/repo',
        'package' => 'owner/repo',
        'url' => $repo->url,
        'description' => 'A package',
    ]);

    Version::create(['package_id' => $package->id, 'version' => 'v1.0.0', 'upstream_version' => 'v1.0.0']);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0'],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo);

    expect($result['queued'])->toBe(0);
    Queue::assertNothingPushed();
});

it('throws for a repository with an unparsable url', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com']);

    expect(fn () => (new SyncRepositoryReleases)->handle($repo))
        ->toThrow(GithubFetchException::class, 'Invalid repository URL');
});

it('throws when the GitHub API request fails', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response(null, 500),
    ]);

    expect(fn () => (new SyncRepositoryReleases)->handle($repo))
        ->toThrow(GithubFetchException::class, 'Failed to fetch releases from GitHub');
});
