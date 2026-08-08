<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Actions\ImportPackage;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Models\Architecture;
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

it('throws when no github repository is declared for the team', function () {
    $team = Team::factory()->create();

    expect(fn () => (new ImportPackage)->handle('owner/repo', 'v1.0.0', $team->id))
        ->toThrow(Exception::class, 'No GithubRepository record found');
});

it('writes a failure import log and rethrows when github api returns error', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([], 404),
    ]);

    expect(fn () => (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id))
        ->toThrow(Exception::class);

    $log = ImportLog::where('github_repository_id', $repo->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->error_message)->not->toBeNull()
        ->and($log->missing_flag)->toBeTrue()
        ->and($log->packages_found)->toBe(0)
        ->and($log->builds_created)->toBe(0)
        ->and($log->type)->toBe(ImportLogType::ImportPackage)
        ->and($log->status)->toBe(ImportStatus::Failed);
});

it('creates package version and build on successful import', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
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

    $result = (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    expect($result['packages_found'])->toBe(1)
        ->and($result['builds_created'])->toBe(1)
        ->and($result['missing'])->toBeFalse();

    $this->assertDatabaseHas('synopkg_packages', ['package' => 'owner/repo']);
    $this->assertDatabaseHas('synopkg_versions', [
        'version' => 'v1.0.0',
        'missing' => 0,
        'spk_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/my-package-x86_64.spk',
    ]);
    $this->assertDatabaseHas('synopkg_builds', ['asset_id' => '12345', 'active' => 1]);

    $log = ImportLog::where('github_repository_id', $repo->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->packages_found)->toBe(1)
        ->and($log->builds_created)->toBe(1)
        ->and($log->missing_flag)->toBeFalse()
        ->and($log->error_message)->toBeNull()
        ->and($log->type)->toBe(ImportLogType::ImportPackage)
        ->and($log->status)->toBe(ImportStatus::Successful);
});

it('skips debug spk files', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                [
                    'id' => 12345,
                    'name' => 'my-package-x86_64-debug.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/my-package-x86_64-debug.spk',
                ],
            ],
        ], 200),
    ]);

    $result = (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    expect($result['packages_found'])->toBe(0)
        ->and($result['builds_created'])->toBe(0)
        ->and($result['missing'])->toBeTrue();

    $this->assertDatabaseCount('synopkg_builds', 0);
});

it('marks version as missing when no valid spk assets', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                [
                    'id' => 12345,
                    'name' => 'source.tar.gz',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/source.tar.gz',
                ],
            ],
        ], 200),
    ]);

    $result = (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    expect($result['missing'])->toBeTrue();

    $version = Version::where('version', 'v1.0.0')->first();
    expect($version)->not->toBeNull()
        ->and((bool) $version->missing)->toBeTrue();
});

it('does not create duplicate builds when same release imported twice', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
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

    (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);
    (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    $this->assertDatabaseCount('synopkg_builds', 1);
});

it('stores a release body longer than 255 characters as the package description', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    $longBody = str_repeat('Changelog entry describing a bug fix or feature in detail. ', 20);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => $longBody,
            'assets' => [
                [
                    'id' => 12345,
                    'name' => 'my-package-x86_64.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/my-package-x86_64.spk',
                ],
            ],
        ], 200),
    ]);

    (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    $this->assertDatabaseHas('synopkg_packages', [
        'package' => 'owner/repo',
        'description' => $longBody,
    ]);
});

it('normalises full github url to owner slash repo path', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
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

    $result = (new ImportPackage)->handle('https://github.com/owner/repo', 'v1.0.0', $repo->team_id);

    expect($result['packages_found'])->toBe(1);
    $this->assertDatabaseHas('synopkg_packages', ['package' => 'owner/repo']);
});

it('still imports an spk asset whose filename matches no known architecture', function () {
    $repo = PackageGitRepository::factory()->create([
        'url' => 'https://github.com/owner/repo',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response('', 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'Release notes',
            'assets' => [
                [
                    'id' => 12345,
                    'name' => 'my-package-riscv64.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/my-package-riscv64.spk',
                ],
            ],
        ], 200),
    ]);

    $result = (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    expect($result['packages_found'])->toBe(1)
        ->and($result['builds_created'])->toBe(1)
        ->and($result['missing'])->toBeFalse();

    $this->assertDatabaseHas('synopkg_builds', ['asset_id' => '12345', 'active' => 1]);

    $version = Version::where('version', 'v1.0.0')->first();
    expect($version)->not->toBeNull();

    $build = $version->builds()->where('asset_id', '12345')->first();
    expect($build)->not->toBeNull()
        ->and($build->architectures)->toBeEmpty();
});
