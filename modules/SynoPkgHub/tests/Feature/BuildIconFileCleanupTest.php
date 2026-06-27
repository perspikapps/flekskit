<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Icon;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('deletes the spk file from disk when a build is deleted', function () {
    $repo = PackageGitRepository::factory()->create();
    $package = Package::create([
        'package' => 'owner/repo',
        'github_repository_id' => $repo->id,
        'name' => 'repo',
        'url' => 'https://github.com/owner/repo',
        'description' => 'Test package',
    ]);
    $version = Version::create(['package_id' => $package->id, 'version' => 'v1.0.0', 'upstream_version' => 'v1.0.0', 'insert_date' => now()]);
    $firmware = Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $dir = storage_path('app/spk');
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $build = Build::create([
        'version_id' => $version->id,
        'firmware_id' => $firmware->id,
        'asset_id' => '1',
        'url' => 'https://example.test/file.spk',
        'path' => 'cleanup_test.spk',
        'insert_date' => now(),
        'active' => true,
    ]);

    $filePath = $dir.'/cleanup_test.spk';
    file_put_contents($filePath, 'dummy');

    expect(file_exists($filePath))->toBeTrue();

    $build->delete();

    expect(file_exists($filePath))->toBeFalse();
});

it('deletes the icon file from disk when an icon is deleted', function () {
    $repo = PackageGitRepository::factory()->create();
    $package = Package::create([
        'package' => 'owner/repo2',
        'github_repository_id' => $repo->id,
        'name' => 'repo2',
        'url' => 'https://github.com/owner/repo2',
        'description' => 'Test package',
    ]);
    $version = Version::create(['package_id' => $package->id, 'version' => 'v1.0.0', 'upstream_version' => 'v1.0.0', 'insert_date' => now()]);

    $dir = storage_path('app/icons');
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $icon = Icon::create([
        'version_id' => $version->id,
        'size' => '72',
        'path' => 'cleanup_icon_test.png',
    ]);

    $filePath = $dir.'/cleanup_icon_test.png';
    file_put_contents($filePath, 'dummy');

    expect(file_exists($filePath))->toBeTrue();

    $icon->delete();

    expect(file_exists($filePath))->toBeFalse();
});
