<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\SynoPkgHub\Actions\SyncRepositoryReleases;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function spkAsset(string $name = 'pkg_x64.spk', int $id = 1): array
{
    return [
        'id' => $id,
        'name' => $name,
        'browser_download_url' => "https://github.com/owner/repo/releases/download/v1.0.0/{$name}",
    ];
}

it('declares a Package/Version and dispatches an import job for each new release tag with an spk asset', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0', 'assets' => [spkAsset('pkg_x64.spk', 1)]],
            ['tag_name' => 'v1.1.0', 'assets' => [spkAsset('pkg_x64.spk', 2)]],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(2)
        ->and($result['skipped'])->toBe(0)
        ->and($result['missing_tags'])->toBe(['v1.0.0', 'v1.1.0']);

    Queue::assertPushed(ImportPackageJob::class, 2);
    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $repo->team_id
        && $job->releaseTag === 'v1.0.0'
        && $job->repositoryUrl === $repo->url
        && $job->triggeredBy === 'manual');

    expect(Version::where('version', 'v1.0.0')->exists())->toBeTrue();

    $log = ImportLog::where('release_tag', 'v1.0.0')->first();
    expect($log->type)->toBe(ImportLogType::SyncRelease)
        ->and($log->status)->toBe(ImportStatus::Successful)
        ->and($log->packages_found)->toBe(1)
        ->and($log->missing_flag)->toBeFalse();
});

it('logs a skipped sync_release entry and does not dispatch a job for a release tag already imported', function () {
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
            ['tag_name' => 'v1.0.0', 'assets' => [spkAsset()]],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo);

    expect($result['queued'])->toBe(0)
        ->and($result['skipped'])->toBe(1);

    Queue::assertNothingPushed();

    $log = ImportLog::where('release_tag', 'v1.0.0')->first();
    expect($log->type)->toBe(ImportLogType::SyncRelease)
        ->and($log->status)->toBe(ImportStatus::Skipped);
});

it('declares the version but does not dispatch a job when the release has no spk asset', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0', 'assets' => []],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo);

    expect($result['queued'])->toBe(0)
        ->and($result['skipped'])->toBe(0);

    Queue::assertNothingPushed();

    expect((bool) Version::where('version', 'v1.0.0')->first()?->missing)->toBeTrue();

    $log = ImportLog::where('release_tag', 'v1.0.0')->first();
    expect($log->status)->toBe(ImportStatus::Successful)
        ->and($log->packages_found)->toBe(0)
        ->and($log->missing_flag)->toBeTrue();
});

it('re-checks and imports a tag whose spk asset finished uploading after an earlier sync found it empty', function () {
    // Regression: a release created before its .spk asset upload finishes
    // (a common CI pattern - create release, then upload build artifacts)
    // must not be skipped forever just because a Version row for its tag
    // already exists from an earlier sync that ran before the asset landed.
    // Seeds the "declared but missing" state directly rather than via a
    // first handle() call, since Http::fake() registrations for the same
    // URL pattern don't override each other within a single test - the
    // first-registered stub keeps matching.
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

    Version::create([
        'package_id' => $package->id,
        'version' => 'v1.0.0',
        'upstream_version' => 'v1.0.0',
        'missing' => true,
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0', 'assets' => [spkAsset()]],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo);

    expect($result['queued'])->toBe(1)
        ->and($result['skipped'])->toBe(0);

    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->releaseTag === 'v1.0.0');

    expect((bool) Version::where('version', 'v1.0.0')->first()?->missing)->toBeFalse();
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

it('does not abort the rest of the sync when one release fails its import phase', function () {
    // Regression: the app's default queue connection is 'sync', so dispatch()
    // runs ImportPackage inline. Without a try/catch around that dispatch,
    // one release's import failure (network hiccup, GitHub rate limit, bad
    // asset) used to bubble up and abort the whole sync loop, silently
    // preventing every later release in the same batch from ever getting
    // its builds created.
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'api.github.com/repos/owner/repo/releases/tags/v1.0.0' => Http::response(null, 500),
        'api.github.com/repos/owner/repo/releases/tags/v1.1.0' => Http::response([
            'name' => 'v1.1.0',
            'body' => 'notes',
            'assets' => [spkAsset('pkg_x86_64.spk', 2)],
        ], 200),
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
        'api.github.com/repos/owner/repo/releases' => Http::response([
            ['tag_name' => 'v1.0.0', 'assets' => [spkAsset('pkg_x86_64.spk', 1)]],
            ['tag_name' => 'v1.1.0', 'assets' => [spkAsset('pkg_x86_64.spk', 2)]],
        ], 200),
    ]);

    $result = (new SyncRepositoryReleases)->handle($repo);

    expect($result['queued'])->toBe(1)
        ->and($result['missing_tags'])->toBe(['v1.1.0']);

    $this->assertDatabaseCount('synopkg_builds', 1);
});
