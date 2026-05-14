<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Actions\ImportPackage;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    // Required firmware record (firmware_id 1 is hardcoded in ImportPackage)
    Firmware::create(['id' => 1, 'version' => '7.1', 'build' => 42218, 'type' => 'release']);

    // Seed architectures with patterns
    Architecture::create(['code' => 'apollolake', 'family' => 'x86_64', 'patterns' => 'apollolake']);
    Architecture::create(['code' => 'geminilake', 'family' => 'x86_64', 'patterns' => 'geminilake']);
    Architecture::create(['code' => 'noarch', 'family' => 'all platforms', 'patterns' => 'noarch']);
});

it('creates one url-only build per spk asset and attaches the correct architecture', function () {
    Http::fake([
        'https://api.github.com/repos/owner/repo' => Http::response([
            'full_name' => 'owner/repo',
            'name' => 'repo',
            'description' => 'Test package',
            'html_url' => 'https://github.com/owner/repo',
        ]),
        'https://api.github.com/repos/owner/repo/releases/latest' => Http::response([
            'tag_name' => 'v1.0.0',
            'html_url' => 'https://github.com/owner/repo/releases/tag/v1.0.0',
            'published_at' => '2024-01-01T00:00:00Z',
            'body' => 'Release notes',
            'assets' => [
                [
                    'id' => 111,
                    'name' => 'package-1.0.0-apollolake.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/package-1.0.0-apollolake.spk',
                ],
                [
                    'id' => 222,
                    'name' => 'package-1.0.0-geminilake.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/package-1.0.0-geminilake.spk',
                ],
            ],
        ]),
    ]);

    $result = (new ImportPackage)->execute('owner/repo');

    expect($result['status'])->toBe('success');

    // One Package, one Version
    expect(Package::count())->toBe(1);
    expect(Version::count())->toBe(1);

    $version = Version::first();
    expect($version->missing)->toBeFalse();

    // Two Builds created — one per asset
    expect(Build::count())->toBe(2);

    // Verify each build: URL stored, path and checksum are null (no file download)
    $build1 = Build::where('asset_id', 111)->firstOrFail();
    expect($build1->url)->toBe('https://github.com/owner/repo/releases/download/v1.0.0/package-1.0.0-apollolake.spk');
    expect($build1->path)->toBeNull();
    expect($build1->checksum)->toBeNull();

    $build2 = Build::where('asset_id', 222)->firstOrFail();
    expect($build2->url)->toBe('https://github.com/owner/repo/releases/download/v1.0.0/package-1.0.0-geminilake.spk');
    expect($build2->path)->toBeNull();
    expect($build2->checksum)->toBeNull();

    // Verify architecture many-to-many attachment
    expect($build1->architectures->pluck('code'))->toContain('apollolake');
    expect($build2->architectures->pluck('code'))->toContain('geminilake');
});

it('marks the version as missing when no spk assets are found', function () {
    Http::fake([
        'https://api.github.com/repos/owner/repo' => Http::response([
            'full_name' => 'owner/repo',
            'name' => 'repo',
            'description' => null,
            'html_url' => 'https://github.com/owner/repo',
        ]),
        'https://api.github.com/repos/owner/repo/releases/latest' => Http::response([
            'tag_name' => 'v2.0.0',
            'html_url' => 'https://github.com/owner/repo/releases/tag/v2.0.0',
            'published_at' => '2024-06-01T00:00:00Z',
            'body' => null,
            'assets' => [
                [
                    'id' => 999,
                    'name' => 'package-2.0.0.tar.gz',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v2.0.0/package-2.0.0.tar.gz',
                ],
            ],
        ]),
    ]);

    $result = (new ImportPackage)->execute('owner/repo');

    expect($result['status'])->toBe('success');
    expect(Build::count())->toBe(0);

    $version = Version::first();
    expect($version->missing)->toBeTrue();
});

it('marks the version as missing when the release has no assets at all', function () {
    Http::fake([
        'https://api.github.com/repos/owner/repo' => Http::response([
            'full_name' => 'owner/repo',
            'name' => 'repo',
            'description' => null,
            'html_url' => 'https://github.com/owner/repo',
        ]),
        'https://api.github.com/repos/owner/repo/releases/latest' => Http::response([
            'tag_name' => 'v3.0.0',
            'html_url' => 'https://github.com/owner/repo/releases/tag/v3.0.0',
            'published_at' => '2024-09-01T00:00:00Z',
            'body' => null,
            'assets' => [],
        ]),
    ]);

    $result = (new ImportPackage)->execute('owner/repo');

    expect($result['status'])->toBe('success');
    expect(Build::count())->toBe(0);

    $version = Version::first();
    expect($version->missing)->toBeTrue();
});

it('skips debug spk assets', function () {
    Http::fake([
        'https://api.github.com/repos/owner/repo' => Http::response([
            'full_name' => 'owner/repo',
            'name' => 'repo',
            'description' => null,
            'html_url' => 'https://github.com/owner/repo',
        ]),
        'https://api.github.com/repos/owner/repo/releases/latest' => Http::response([
            'tag_name' => 'v4.0.0',
            'html_url' => 'https://github.com/owner/repo/releases/tag/v4.0.0',
            'published_at' => '2024-09-01T00:00:00Z',
            'body' => null,
            'assets' => [
                [
                    'id' => 401,
                    'name' => 'package-4.0.0-noarch.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v4.0.0/package-4.0.0-noarch.spk',
                ],
                [
                    'id' => 402,
                    'name' => 'package-4.0.0-noarch-debug.spk',
                    'browser_download_url' => 'https://github.com/owner/repo/releases/download/v4.0.0/package-4.0.0-noarch-debug.spk',
                ],
            ],
        ]),
    ]);

    $result = (new ImportPackage)->execute('owner/repo');

    expect($result['status'])->toBe('success');
    // Only the non-debug asset creates a Build
    expect(Build::count())->toBe(1);
    expect(Build::first()->asset_id)->toBe('401');
});

it('returns an error when the github repo api call fails', function () {
    Http::fake([
        'https://api.github.com/repos/owner/repo' => Http::response(null, 404),
    ]);

    $result = (new ImportPackage)->execute('owner/repo');

    expect($result['status'])->toBe('error');
    expect($result['message'])->toContain('Failed to fetch repo from GitHub');
});

it('returns an error when the github release api call fails', function () {
    Http::fake([
        'https://api.github.com/repos/owner/repo' => Http::response([
            'full_name' => 'owner/repo',
            'name' => 'repo',
            'description' => null,
            'html_url' => 'https://github.com/owner/repo',
        ]),
        'https://api.github.com/repos/owner/repo/releases/latest' => Http::response(null, 404),
    ]);

    $result = (new ImportPackage)->execute('owner/repo');

    expect($result['status'])->toBe('error');
    expect($result['message'])->toContain('Failed to fetch latest release from GitHub');
});
