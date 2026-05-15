<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('dispatches the import package action with correct arguments', function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                [
                    'id' => 12345,
                    'name' => 'my-package-x86_64.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/my-package-x86_64.spk',
                ],
            ],
        ], 200),
    ]);

    $job = new ImportPackageJob(
        teamId: $repo->team_id,
        releaseTag: 'v1.0.0',
        repositoryUrl: 'https://github.com/owner/repo',
        triggeredBy: 'webhook',
    );

    $job->handle();

    $this->assertDatabaseHas('synopkg_import_logs', [
        'team_id' => $repo->team_id,
        'release_tag' => 'v1.0.0',
        'triggered_by' => 'webhook',
        'packages_found' => 1,
        'builds_created' => 1,
    ]);

    $this->assertDatabaseHas('synopkg_packages', ['package' => 'owner/repo']);
    $this->assertDatabaseHas('synopkg_builds', ['asset_id' => '12345', 'active' => 1]);

    $log = ImportLog::where('team_id', $repo->team_id)->first();
    expect($log)->not->toBeNull()
        ->and($log->error_message)->toBeNull();
});
