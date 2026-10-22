<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Enums\BuildStatus;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createCatalogFixture(int $teamId, string $packageName = 'owner/repo'): array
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
        'path' => 'owner-repo.spk',
        'url' => 'https://example.com/owner-repo.spk',
        'checksum' => 'abc123',
        'status' => BuildStatus::Ready->value,
        'active' => true,
    ]);

    $build->architectures()->attach($architecture->id);

    return ['repo' => $repo, 'package' => $package, 'version' => $version, 'build' => $build, 'firmware' => $firmware];
}

it('returns the catalog scoped to the token team and updates last_used_at', function () {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    $fixture = createCatalogFixture($team->id, 'owner/repo');
    createCatalogFixture($otherTeam->id, 'other/repo');

    $plainToken = CatalogToken::generateToken();
    $catalogToken = CatalogToken::factory()
        ->withPlainToken($plainToken)
        ->create(['team_id' => $team->id, 'last_used_at' => null]);

    $response = $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]));

    $response->assertOk();
    $packages = $response->json('packages');

    expect($packages)->toHaveCount(1)
        ->and($packages[0]['package'])->toBe('owner/repo');

    expect($catalogToken->fresh()->last_used_at)->not->toBeNull();
});

it('exposes the spk INFO package/version identity, not the repo path/release tag', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id, 'owner/repo');

    $fixture['package']->update(['spk_package' => 'testpkg']);
    $fixture['version']->update(['spk_version' => '1.2.3-4']);
    $fixture['build']->update(['size' => 654321]);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $response = $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]));

    $response->assertOk();
    $entry = $response->json('packages.0');

    expect($entry['package'])->toBe('testpkg')
        ->and($entry['version'])->toBe('1.2.3-4')
        ->and($entry['md5'])->toBe('abc123')
        ->and($entry['size'])->toBe(654321)
        ->and($entry)->not->toHaveKey('checksum');
});

it('falls back to the repo path/release tag when spk identity has not been extracted yet', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id, 'owner/repo');

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $response = $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]));

    $response->assertOk();
    $entry = $response->json('packages.0');

    expect($entry['package'])->toBe('owner/repo')
        ->and($entry['version'])->toBe('1.0.0');
});

it('matches a build declaring noarch against any requested DSM architecture', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id, 'owner/repo');

    $noarch = Architecture::firstOrCreate(['code' => 'noarch'], ['family' => 'all platforms', 'patterns' => 'noarch']);
    $fixture['build']->architectures()->sync([$noarch->id]);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $response = $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'apollolake',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]));

    $response->assertOk();
    expect($response->json('packages'))->toHaveCount(1);
});

it('also accepts the catalog request as POST', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id, 'owner/repo');

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $response = $this->postJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]));

    $response->assertOk();
    expect($response->json('packages'))->toHaveCount(1);
});

it('returns 404 for an unknown token', function () {
    $response = $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => 'does-not-exist',
        'arch' => 'x86_64',
        'build' => 42818,
        'language' => 'enu',
    ]));

    $response->assertNotFound();
});

it('returns 404 for a revoked token', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();

    $catalogToken = CatalogToken::factory()
        ->withPlainToken($plainToken)
        ->create(['team_id' => $team->id]);

    $catalogToken->delete();

    $response = $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => 42818,
        'language' => 'enu',
    ]));

    $response->assertNotFound();
});

it('logs a synology ImportLog entry with the request params on a valid catalog request', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]))->assertOk();

    $this->assertDatabaseHas('synopkg_import_logs', [
        'team_id' => $team->id,
        'type' => 'synology',
        'status' => 'successful',
    ]);

    $log = ImportLog::where('team_id', $team->id)->where('type', 'synology')->firstOrFail();
    expect(json_decode($log->details, true))->toMatchArray(['arch' => 'x86_64', 'language' => 'enu']);
});

it('does not log an ImportLog entry when the DSM params are missing', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $team->id]);

    $this->get(route('synopkghub.synopkg.catalog', ['token' => $plainToken]));

    $this->assertDatabaseCount('synopkg_import_logs', 0);
});

it('redirects to the welcome page when the DSM params are missing, valid token', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();

    CatalogToken::factory()
        ->withPlainToken($plainToken)
        ->create(['team_id' => $team->id]);

    $response = $this->get(route('synopkghub.synopkg.catalog', ['token' => $plainToken]));

    $response->assertRedirect(route('welcome'));
});

it('redirects to the welcome page when the DSM params are missing, invalid token', function () {
    $response = $this->get(route('synopkghub.synopkg.catalog', ['token' => 'does-not-exist']));

    $response->assertRedirect(route('welcome'));
});

it('records a download and redirects to the build asset url', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()
        ->withPlainToken($plainToken)
        ->create(['team_id' => $team->id]);

    $response = $this->get(route('synopkghub.synopkg.download', [
        'token' => $plainToken,
        'build' => $fixture['build']->id,
    ]));

    $response->assertRedirect('https://example.com/owner-repo.spk');

    $this->assertDatabaseHas('synopkg_downloads', [
        'build_id' => $fixture['build']->id,
    ]);
});

it('returns 404 when downloading a build belonging to a different team token', function () {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    $fixture = createCatalogFixture($team->id);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()
        ->withPlainToken($plainToken)
        ->create(['team_id' => $otherTeam->id]);

    $response = $this->get(route('synopkghub.synopkg.download', [
        'token' => $plainToken,
        'build' => $fixture['build']->id,
    ]));

    $response->assertNotFound();
});

it('includes a shared repository in the catalog of a team with an enabled grant', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();

    $fixture = createCatalogFixture($owningTeam->id, 'owner/shared');

    CatalogGrant::factory()->create([
        'package_git_repository_id' => $fixture['repo']->id,
        'granted_team_id' => $grantedTeam->id,
        'enabled' => true,
    ]);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $grantedTeam->id]);

    $response = $this->postJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]));

    $response->assertOk();
    expect($response->json('packages'))->toHaveCount(1)
        ->and($response->json('packages.0.package'))->toBe('owner/shared');
});

it('excludes a repository not granted to a third-party team', function () {
    $owningTeam = Team::factory()->create();
    $thirdPartyTeam = Team::factory()->create();

    createCatalogFixture($owningTeam->id, 'owner/private');

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $thirdPartyTeam->id]);

    $response = $this->postJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => 42818,
        'language' => 'enu',
    ]));

    $response->assertOk();
    expect($response->json('packages'))->toBe([]);
});

it('allows a granted team to download a build from the shared repository', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();

    $fixture = createCatalogFixture($owningTeam->id, 'owner/shared');

    CatalogGrant::factory()->create([
        'package_git_repository_id' => $fixture['repo']->id,
        'granted_team_id' => $grantedTeam->id,
        'enabled' => true,
    ]);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $grantedTeam->id]);

    $response = $this->get(route('synopkghub.synopkg.download', [
        'token' => $plainToken,
        'build' => $fixture['build']->id,
    ]));

    $response->assertRedirect('https://example.com/owner-repo.spk');
});

it('returns 404 for a revoked grant', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();

    $fixture = createCatalogFixture($owningTeam->id, 'owner/shared');

    CatalogGrant::factory()->create([
        'package_git_repository_id' => $fixture['repo']->id,
        'granted_team_id' => $grantedTeam->id,
        'enabled' => false,
    ]);

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->withPlainToken($plainToken)->create(['team_id' => $grantedTeam->id]);

    $response = $this->get(route('synopkghub.synopkg.download', [
        'token' => $plainToken,
        'build' => $fixture['build']->id,
    ]));

    $response->assertNotFound();
});

it('does not rewrite last_used_at on every request', function () {
    $team = Team::factory()->create();
    $fixture = createCatalogFixture($team->id);

    $plainToken = CatalogToken::generateToken();
    $recentlyUsed = now()->subMinute()->startOfSecond();
    $catalogToken = CatalogToken::factory()
        ->withPlainToken($plainToken)
        ->create(['team_id' => $team->id, 'last_used_at' => $recentlyUsed]);

    $this->getJson(route('synopkghub.synopkg.catalog', [
        'token' => $plainToken,
        'arch' => 'x86_64',
        'build' => $fixture['firmware']->build,
        'language' => 'enu',
    ]))->assertOk();

    expect($catalogToken->fresh()->last_used_at->equalTo($recentlyUsed))->toBeTrue();
});

it('rate limits catalog requests per client', function () {
    $url = route('synopkghub.synopkg.catalog', ['token' => 'invalid', 'arch' => 'x86_64', 'build' => 42818, 'language' => 'enu']);

    foreach (range(1, 60) as $attempt) {
        $this->getJson($url)->assertNotFound();
    }

    $this->getJson($url)->assertTooManyRequests();
});
