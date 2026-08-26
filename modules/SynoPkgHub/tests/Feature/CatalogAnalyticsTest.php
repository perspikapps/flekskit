<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Enums\BuildStatus;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Download;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createDownloadFixture(int $teamId, string $packageName): Download
{
    $repo = PackageGitRepository::factory()->create(['team_id' => $teamId]);

    $package = Package::create([
        'github_repository_id' => $repo->id,
        'name' => $packageName,
        'package' => $packageName,
        'url' => "https://github.com/{$packageName}",
        'description' => 'A package',
    ]);

    $version = Version::create([
        'package_id' => $package->id,
        'version' => '1',
        'upstream_version' => '1.0.0',
    ]);

    $architecture = Architecture::firstOrCreate(['code' => 'x86_64'], ['family' => 'x86', 'patterns' => 'x86_64']);
    $firmware = Firmware::firstOrCreate(['build' => 42818], ['version' => '7.2', 'type' => 'DSM']);

    $build = Build::create([
        'version_id' => $version->id,
        'firmware_id' => $firmware->id,
        'asset_id' => '1',
        'path' => "{$packageName}.spk",
        'url' => "https://example.com/{$packageName}.spk",
        'checksum' => 'abc123',
        'status' => BuildStatus::Ready->value,
        'active' => true,
    ]);

    return Download::create([
        'build_id' => $build->id,
        'architecture_id' => $architecture->id,
        'firmware_build' => $firmware->build,
    ]);
}

function tenantScopedDownloads(int $teamId)
{
    return Download::whereHas('build.version.package.githubRepository', function ($query) use ($teamId) {
        $query->where('team_id', $teamId);
    });
}

it('scopes downloads to the current team only', function () {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    createDownloadFixture($team->id, 'owner/repo');
    createDownloadFixture($otherTeam->id, 'other/repo');

    expect(tenantScopedDownloads($team->id)->count())->toBe(1)
        ->and(tenantScopedDownloads($otherTeam->id)->count())->toBe(1);
});

it('resolves the most downloaded package within a team scope', function () {
    $team = Team::factory()->create();

    createDownloadFixture($team->id, 'owner/popular');
    createDownloadFixture($team->id, 'owner/popular');
    createDownloadFixture($team->id, 'owner/rare');

    $topPackage = tenantScopedDownloads($team->id)
        ->join('synopkg_builds', 'synopkg_builds.id', '=', 'synopkg_downloads.build_id')
        ->join('synopkg_versions', 'synopkg_versions.id', '=', 'synopkg_builds.version_id')
        ->join('synopkg_packages', 'synopkg_packages.id', '=', 'synopkg_versions.package_id')
        ->selectRaw('synopkg_packages.name as name, count(*) as downloads')
        ->groupBy('synopkg_packages.name')
        ->orderByDesc('downloads')
        ->first();

    expect($topPackage->name)->toBe('owner/popular')
        ->and((int) $topPackage->downloads)->toBe(2);
});
