<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Jobs\ImportReleaseJob;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('delegates to the ImportRelease action with its constructor arguments', function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);
    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                ['id' => 12345, 'name' => 'test-package-x86_64.spk', 'browser_download_url' => 'https://example.test/pkg.spk'],
            ],
        ], 200),
        'example.test/*' => Http::response($spkBinary, 200),
    ]);

    $job = new ImportReleaseJob(
        repositoryId: $repo->id,
        releaseTag: 'v1.0.0',
        triggeredBy: 'webhook',
    );

    $job->handle();

    $this->assertDatabaseHas('synopkg_import_logs', [
        'github_repository_id' => $repo->id,
        'release_tag' => 'v1.0.0',
        'triggered_by' => 'webhook',
        'packages_found' => 1,
        'builds_created' => 1,
    ]);

    $this->assertDatabaseHas('synopkg_packages', ['package' => 'owner/repo']);
    $this->assertDatabaseHas('synopkg_builds', ['asset_id' => '12345', 'active' => 1, 'status' => 'ready']);

    $log = ImportLog::where('github_repository_id', $repo->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->error_message)->toBeNull();
});

it('uses the release payload passed to it instead of refetching from GitHub', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    Http::fake();
    Http::preventStrayRequests();

    $job = new ImportReleaseJob(
        repositoryId: $repo->id,
        releaseTag: 'v1.0.0',
        triggeredBy: 'webhook',
        releasePayload: ['name' => 'v1.0.0', 'body' => 'notes', 'assets' => []],
    );

    $job->handle();

    Http::assertNothingSent();
    $this->assertDatabaseHas('synopkg_versions', ['version' => 'v1.0.0', 'status' => 'missing']);
});
