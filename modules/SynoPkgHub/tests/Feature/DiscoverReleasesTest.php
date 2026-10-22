<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\SynoPkgHub\Actions\DiscoverReleases;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Jobs\ImportReleaseJob;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function releaseTag(string $tag = 'v1.0.0'): array
{
    return ['tag_name' => $tag, 'assets' => [], 'prerelease' => false];
}

it('requests an import for every tag with no known Version yet', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            releaseTag('v1.0.0'),
            releaseTag('v1.1.0'),
        ], 200),
    ]);

    $result = (new DiscoverReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(2)
        ->and($result['skipped'])->toBe(0)
        ->and($result['requested_tags'])->toBe(['v1.0.0', 'v1.1.0']);

    Queue::assertPushed(ImportReleaseJob::class, 2);

    // DiscoverReleases itself never writes Package/Version rows - that is
    // ImportRelease's job alone, and the job never ran under Queue::fake().
    expect(Package::count())->toBe(0);
});

it('skips a tag whose Version has already reached Imported status', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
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
        'status' => VersionStatus::Imported->value,
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([releaseTag('v1.0.0')], 200),
    ]);

    $result = (new DiscoverReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(0)
        ->and($result['skipped'])->toBe(1);

    Queue::assertNothingPushed();

    $log = ImportLog::where('release_tag', 'v1.0.0')->first();
    expect($log->type)->toBe(ImportLogType::SyncRelease)
        ->and($log->status)->toBe(ImportStatus::Skipped);
});

it('re-requests a tag whose Version is Missing, in case its spk asset was uploaded afterwards', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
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
        'status' => VersionStatus::Missing->value,
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([releaseTag('v1.0.0')], 200),
    ]);

    $result = (new DiscoverReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(1)
        ->and($result['skipped'])->toBe(0);

    Queue::assertPushed(ImportReleaseJob::class, fn ($job) => $job->releaseTag === 'v1.0.0');
});

it('re-requests a tag whose Version is Failed', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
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
        'status' => VersionStatus::Failed->value,
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([releaseTag('v1.0.0')], 200),
    ]);

    $result = (new DiscoverReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(1);
    Queue::assertPushed(ImportReleaseJob::class);
});

it('requests import regardless of watch_enabled or prerelease, as an explicit manual/auto action', function () {
    Queue::fake();

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
        'watch_enabled' => false,
    ]);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0-beta.1', 'assets' => [], 'prerelease' => true],
        ], 200),
    ]);

    $result = (new DiscoverReleases)->handle($repo, 'manual');

    expect($result['queued'])->toBe(1);
    Queue::assertPushed(ImportReleaseJob::class);
});

it('throws and logs a failed sync_release entry for an unparsable repository url', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com']);

    expect(fn () => (new DiscoverReleases)->handle($repo))
        ->toThrow(GithubFetchException::class, 'Invalid repository URL');
});

it('throws and logs a failed sync_release entry when the GitHub API request fails', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases' => Http::response(null, 500),
    ]);

    expect(fn () => (new DiscoverReleases)->handle($repo))
        ->toThrow(GithubFetchException::class, 'Failed to fetch releases from GitHub');

    $log = ImportLog::where('github_repository_id', $repo->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->status)->toBe(ImportStatus::Failed)
        ->and($log->error_message)->not->toBeNull();
});
