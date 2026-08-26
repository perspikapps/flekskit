<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Actions\ImportRelease;
use Modules\SynoPkgHub\Enums\BuildStatus;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);
});

it('throws when the repository does not exist', function () {
    expect(fn () => (new ImportRelease)->handle(999999, 'v1.0.0'))
        ->toThrow(Exception::class);
});

it('writes a failure import log and rethrows when github api returns error', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([], 404),
    ]);

    expect(fn () => (new ImportRelease)->handle($repo->id, 'v1.0.0'))
        ->toThrow(Exception::class);

    $log = ImportLog::where('github_repository_id', $repo->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->error_message)->not->toBeNull()
        ->and($log->missing_flag)->toBeTrue()
        ->and($log->packages_found)->toBe(0)
        ->and($log->builds_created)->toBe(0)
        ->and($log->type)->toBe(ImportLogType::ImportRelease)
        ->and($log->status)->toBe(ImportStatus::Failed);
});

it('declares package and version, and marks the version missing when no spk assets exist', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                ['id' => 1, 'name' => 'source.tar.gz', 'browser_download_url' => 'https://example.test/source.tar.gz'],
            ],
        ], 200),
    ]);

    $result = (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($result['status'])->toBe(VersionStatus::Missing)
        ->and($result['spk_assets'])->toBe(0)
        ->and($result['builds_ready'])->toBe(0);

    $this->assertDatabaseHas('synopkg_packages', ['package' => 'owner/repo']);
    $version = Version::where('version', 'v1.0.0')->first();
    expect($version->status)->toBe(VersionStatus::Missing);
});

it('skips debug spk files', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                ['id' => 1, 'name' => 'my-package-x86_64-debug.spk', 'browser_download_url' => 'https://example.test/debug.spk'],
            ],
        ], 200),
    ]);

    $result = (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($result['status'])->toBe(VersionStatus::Missing);
    $this->assertDatabaseCount('synopkg_builds', 0);
});

it('marks the version failed when spk assets exist but none can be downloaded', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                ['id' => 1, 'name' => 'my-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response('', 200),
    ]);

    $result = (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($result['status'])->toBe(VersionStatus::Failed)
        ->and($result['spk_assets'])->toBe(1)
        ->and($result['builds_ready'])->toBe(0);

    $build = Build::where('asset_id', '1')->first();
    expect($build)->not->toBeNull()
        ->and($build->status)->toBe(BuildStatus::Failed)
        ->and($build->active)->toBeFalse()
        ->and($build->checksum)->toBeNull();
});

it('does not create duplicate builds when the same release is imported twice', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                ['id' => 1, 'name' => 'my-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response('', 200),
    ]);

    (new ImportRelease)->handle($repo->id, 'v1.0.0');
    (new ImportRelease)->handle($repo->id, 'v1.0.0');

    $this->assertDatabaseCount('synopkg_builds', 1);
});

it('never resurrects a build the owner manually deactivated once it has been Ready before', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [
                ['id' => 1, 'name' => 'test-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response($spkBinary, 200),
    ]);

    (new ImportRelease)->handle($repo->id, 'v1.0.0');

    $build = Build::where('asset_id', '1')->first();
    expect($build->status)->toBe(BuildStatus::Ready)
        ->and($build->active)->toBeTrue();

    // Owner manually pulls it from the catalog without deleting it.
    $build->update(['active' => false]);

    // Re-importing the exact same release must not silently re-activate it.
    (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($build->fresh()->active)->toBeFalse();
});

it('never regresses an already-Ready build to Failed on a transient re-import failure', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [
                ['id' => 1, 'name' => 'test-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response($spkBinary, 200),
    ]);

    (new ImportRelease)->handle($repo->id, 'v1.0.0');

    $build = Build::where('asset_id', '1')->first();
    $originalChecksum = $build->checksum;
    expect($build->status)->toBe(BuildStatus::Ready);

    // A later re-import hits a transient network failure downloading the
    // same already-imported asset.
    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [
                ['id' => 1, 'name' => 'test-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response('', 500),
    ]);

    $result = (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($result['status'])->toBe(VersionStatus::Imported)
        ->and($build->fresh()->status)->toBe(BuildStatus::Ready)
        ->and($build->fresh()->active)->toBeTrue()
        ->and($build->fresh()->checksum)->toBe($originalChecksum);
});

it('auto-activates a build the moment it first becomes Ready, even on a retry of a previously Failed build', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [
                ['id' => 1, 'name' => 'test-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response('', 200),
    ]);

    (new ImportRelease)->handle($repo->id, 'v1.0.0');

    $build = Build::where('asset_id', '1')->first();
    expect($build->status)->toBe(BuildStatus::Failed)
        ->and($build->active)->toBeFalse();

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [
                ['id' => 1, 'name' => 'test-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response($spkBinary, 200),
    ]);

    (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($build->fresh()->status)->toBe(BuildStatus::Ready)
        ->and($build->fresh()->active)->toBeTrue();
});

it('still imports an spk asset whose filename matches no known architecture, leaving it without one', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [
                ['id' => 1, 'name' => 'my-package-riscv64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response($spkBinary, 200),
    ]);

    $result = (new ImportRelease)->handle($repo->id, 'v1.0.0');

    expect($result['status'])->toBe(VersionStatus::Imported);

    $build = Build::where('asset_id', '1')->first();
    expect($build->status)->toBe(BuildStatus::Ready)
        ->and($build->architectures)->toBeEmpty();
});

it('uses the already-known release payload instead of refetching from GitHub when one is supplied', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake();
    Http::preventStrayRequests();

    $result = (new ImportRelease)->handle($repo->id, 'v1.0.0', 'webhook', [
        'name' => 'v1.0.0',
        'body' => 'notes',
        'assets' => [],
    ]);

    expect($result['status'])->toBe(VersionStatus::Missing);
    Http::assertNothingSent();
});
