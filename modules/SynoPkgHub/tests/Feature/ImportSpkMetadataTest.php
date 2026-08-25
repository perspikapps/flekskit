<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Actions\ImportPackage;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Language;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Build a minimal .spk (plain tar archive) containing only an INFO manifest
 * with the given key=value pairs, for tests that need control over INFO
 * content the checked-in tests/Fixtures/test-package.spk fixture doesn't
 * cover (e.g. the `arch` key).
 */
function buildTestSpk(array $info): string
{
    $path = sys_get_temp_dir().'/synopkg_test_'.bin2hex(random_bytes(8)).'.spk';

    $phar = new PharData($path, 0, null, Phar::TAR);
    $lines = collect($info)->map(fn ($value, $key) => "{$key}=\"{$value}\"")->implode("\n");
    $phar->addFromString('INFO', $lines);

    $binary = file_get_contents($path);
    unlink($path);

    return $binary;
}

it('extracts real spk metadata end to end', function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);
    Language::create(['code' => 'ger', 'description' => 'German']);

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response($spkBinary, 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.2.3',
            'body' => 'release notes',
            'assets' => [[
                'id' => 999,
                'name' => 'test-package-x86_64.spk',
                'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.2.3/test-package-x86_64.spk',
            ]],
        ], 200),
    ]);

    (new ImportPackage)->handle('owner/repo', 'v1.2.3', $repo->team_id);

    $version = Version::where('version', 'v1.2.3')->first();

    expect($version->package->spk_package)->toBe('testpkg')
        ->and($version->spk_version)->toBe('1.2.3');

    expect($version->maintainer)->toBe('Test Maintainer')
        ->and($version->maintainer_url)->toBe('https://example.test/maintainer')
        ->and($version->distributor)->toBe('Test Distributor')
        ->and($version->dependencies)->toBe('Node.js_v22')
        ->and($version->conflicts)->toBe('OldPkg')
        ->and(trim($version->conf_dependencies))->toBe('dependency manifest')
        ->and(trim($version->conf_privilege))->toBe('privilege manifest')
        ->and(trim($version->conf_resource))->toBe('resource manifest')
        ->and((bool) $version->install_wizard)->toBeTrue()
        ->and((bool) $version->upgrade_wizard)->toBeFalse()
        ->and((bool) $version->startable)->toBeFalse()
        ->and(trim($version->license))->toBe('license text');

    $build = $version->builds->first();
    expect($build->checksum)->not->toBeNull()
        ->and($build->extract_size)->toBe(12345)
        ->and($build->size)->toBe(strlen($spkBinary))
        ->and($build->path)->toBe("{$build->id}.spk");

    $this->assertFileExists(storage_path('app/spk/'.$build->path));

    expect($version->descriptions()->count())->toBe(2)
        ->and($version->displayNames()->count())->toBe(2)
        ->and($version->icons()->count())->toBe(2);

    $enuLanguage = Language::where('code', 'enu')->first();
    $description = $version->descriptions()->where('language_id', $enuLanguage->id)->first();
    expect($description->description)->toBe('A test package');

    $gerLanguage = Language::where('code', 'ger')->first();
    $gerDescription = $version->descriptions()->where('language_id', $gerLanguage->id)->first();
    expect($gerDescription->description)->toBe('Ein Testpaket');

    $icon = $version->icons()->where('size', '256')->first();
    $this->assertFileExists(storage_path('app/icons/'.$icon->path));
});

it('creates a Language row on the fly for a locale the spk declares but the app has not seeded yet', function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    expect(Language::where('code', 'ger')->exists())->toBeFalse();

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    $spkBinary = file_get_contents(__DIR__.'/../Fixtures/test-package.spk');

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response($spkBinary, 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.2.3',
            'body' => 'release notes',
            'assets' => [[
                'id' => 999,
                'name' => 'test-package-x86_64.spk',
                'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.2.3/test-package-x86_64.spk',
            ]],
        ], 200),
    ]);

    (new ImportPackage)->handle('owner/repo', 'v1.2.3', $repo->team_id);

    $language = Language::where('code', 'ger')->first();
    expect($language)->not->toBeNull()
        ->and($language->description)->toBeNull();

    $version = Version::where('version', 'v1.2.3')->first();
    expect($version->descriptions()->count())->toBe(2)
        ->and($version->displayNames()->count())->toBe(2);

    $gerLanguage = Language::where('code', 'ger')->first();
    expect($version->descriptions()->where('language_id', $gerLanguage->id)->first()->description)->toBe('Ein Testpaket')
        ->and($version->displayNames()->where('language_id', $gerLanguage->id)->first()->display_name)->toBe('Testpaket');
});

it('overrides the GitHub release placeholder name/description with the .spk INFO displayname/description once parsed', function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    $spkBinary = buildTestSpk([
        'package' => 'realpkg',
        'version' => '2.0.0',
        'displayname' => 'Real Display Name',
        'description' => 'The real spk description',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response($spkBinary, 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'GitHub Release Name',
            'body' => 'GitHub release notes, not the real spk description',
            'assets' => [[
                'id' => 555,
                'name' => 'real-package-x86_64.spk',
                'browser_download_url' => 'https://github.com/owner/repo/releases/download/v2.0.0/real-package-x86_64.spk',
            ]],
        ], 200),
    ]);

    (new ImportPackage)->handle('owner/repo', 'v2.0.0', $repo->team_id);

    $package = Package::where('package', 'owner/repo')->first();

    expect($package->name)->toBe('Real Display Name')
        ->and($package->description)->toBe('The real spk description');
});

it('falls back to the .spk INFO package identity for name when no displayname is declared', function () {
    Architecture::create(['code' => 'x86_64', 'family' => 'x86', 'patterns' => 'x86_64']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    $spkBinary = buildTestSpk(['package' => 'barepkg', 'version' => '1.0.0']);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response($spkBinary, 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'GitHub Release Name',
            'body' => 'notes',
            'assets' => [[
                'id' => 556,
                'name' => 'bare-package-x86_64.spk',
                'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/bare-package-x86_64.spk',
            ]],
        ], 200),
    ]);

    (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    $package = Package::where('package', 'owner/repo')->first();

    expect($package->name)->toBe('barepkg');
});

it('associates a build with every architecture declared in the .spk INFO arch key, not just the filename guess', function () {
    Architecture::create(['code' => 'apollolake', 'family' => 'x86_64', 'patterns' => 'apollolake']);
    Architecture::create(['code' => 'avoton', 'family' => 'x86_64', 'patterns' => 'avoton']);
    Firmware::create(['version' => '7.2', 'build' => 42818, 'type' => 'DSM']);

    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com/owner/repo']);

    $spkBinary = buildTestSpk([
        'package' => 'archpkg',
        'version' => '1.0.0',
        'arch' => 'apollolake avoton',
    ]);

    Http::fake([
        'github.com/owner/repo/releases/download/*' => Http::response($spkBinary, 200),
        'api.github.com/repos/*/releases/tags/*' => Http::response([
            'name' => 'v1.0.0',
            'body' => 'notes',
            'assets' => [[
                'id' => 777,
                // Deliberately no arch codename in the filename - the real
                // architecture list only lives in the .spk's own INFO.
                'name' => 'arch-package-generic.spk',
                'browser_download_url' => 'https://github.com/owner/repo/releases/download/v1.0.0/arch-package-generic.spk',
            ]],
        ], 200),
    ]);

    (new ImportPackage)->handle('owner/repo', 'v1.0.0', $repo->team_id);

    $version = Version::where('version', 'v1.0.0')->first();
    $build = $version->builds->first();

    expect($build->architectures->pluck('code')->sort()->values()->all())->toBe(['apollolake', 'avoton']);
});
