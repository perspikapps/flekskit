<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('returns 401 when token query parameter is missing', function () {
    $this->getJson('/synopkghub/catalog')
        ->assertUnauthorized();
});

it('returns 401 when token is empty string', function () {
    $this->getJson('/synopkghub/catalog?token=')
        ->assertUnauthorized();
});

it('returns 401 when token is invalid', function () {
    $this->getJson('/synopkghub/catalog?token=invalid-token')
        ->assertUnauthorized();
});

it('returns valid synology catalog json for a valid token', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->create([
        'team_id' => $team->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
    ]);

    $firmware = Firmware::factory()->create();
    $package = Package::factory()->forTeam($team)->create();
    $version = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '1.0.0',
    ]);
    Build::factory()->create([
        'version_id' => $version->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $response = $this->getJson('/synopkghub/catalog?token='.$plainToken);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'packages',
            'keyrings',
        ])
        ->assertJson([
            'keyrings' => [],
        ]);

    $packages = $response->json('packages');
    expect($packages)->toHaveCount(1);
    expect($packages[0]['package'])->toBe($package->package);
    expect($packages[0]['version'])->toBe('1.0.0');
});

it('tracks last_used_at on a valid catalog request', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    $catalogToken = CatalogToken::factory()->create([
        'team_id' => $team->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
        'last_used_at' => null,
    ]);

    $this->getJson('/synopkghub/catalog?token='.$plainToken)->assertSuccessful();

    expect($catalogToken->fresh()->last_used_at)->not->toBeNull();
});

it('only returns packages belonging to the token team', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->create([
        'team_id' => $teamA->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
    ]);

    $firmware = Firmware::factory()->create();

    $packageA = Package::factory()->forTeam($teamA)->create();
    $versionA = Version::factory()->create([
        'package_id' => $packageA->id,
        'upstream_version' => '1.0.0',
    ]);
    Build::factory()->create([
        'version_id' => $versionA->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $packageB = Package::factory()->forTeam($teamB)->create();
    $versionB = Version::factory()->create([
        'package_id' => $packageB->id,
        'upstream_version' => '2.0.0',
    ]);
    Build::factory()->create([
        'version_id' => $versionB->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $response = $this->getJson('/synopkghub/catalog?token='.$plainToken);

    $response->assertSuccessful();

    $packages = $response->json('packages');
    expect($packages)->toHaveCount(1);
    expect($packages[0]['package'])->toBe($packageA->package);
});

it('returns the highest semver version for each package', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->create([
        'team_id' => $team->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
    ]);
    $firmware = Firmware::factory()->create();

    $package = Package::factory()->forTeam($team)->create();

    $v1 = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '1.0.0',
    ]);
    Build::factory()->create([
        'version_id' => $v1->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $v2 = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '2.5.1',
    ]);
    Build::factory()->create([
        'version_id' => $v2->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $v3 = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '1.9.9',
    ]);
    Build::factory()->create([
        'version_id' => $v3->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $response = $this->getJson('/synopkghub/catalog?token='.$plainToken);

    $response->assertSuccessful();
    $packages = $response->json('packages');
    expect($packages)->toHaveCount(1);
    expect($packages[0]['version'])->toBe('2.5.1');
});

it('excludes versions with no active builds from version selection', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->create([
        'team_id' => $team->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
    ]);
    $firmware = Firmware::factory()->create();

    $package = Package::factory()->forTeam($team)->create();

    // Highest version but all builds are inactive
    $highVersion = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '9.9.9',
    ]);
    Build::factory()->inactive()->create([
        'version_id' => $highVersion->id,
        'firmware_id' => $firmware->id,
    ]);

    // Lower version with an active build
    $lowerVersion = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '1.0.0',
    ]);
    Build::factory()->create([
        'version_id' => $lowerVersion->id,
        'firmware_id' => $firmware->id,
        'active' => true,
    ]);

    $response = $this->getJson('/synopkghub/catalog?token='.$plainToken);

    $response->assertSuccessful();
    $packages = $response->json('packages');
    expect($packages)->toHaveCount(1);
    expect($packages[0]['version'])->toBe('1.0.0');
});

it('excludes packages with no active builds entirely', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->create([
        'team_id' => $team->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
    ]);
    $firmware = Firmware::factory()->create();

    $package = Package::factory()->forTeam($team)->create();
    $version = Version::factory()->create([
        'package_id' => $package->id,
        'upstream_version' => '1.0.0',
    ]);
    Build::factory()->inactive()->create([
        'version_id' => $version->id,
        'firmware_id' => $firmware->id,
    ]);

    $response = $this->getJson('/synopkghub/catalog?token='.$plainToken);

    $response->assertSuccessful();
    $packages = $response->json('packages');
    expect($packages)->toBeEmpty();
});

it('returns empty packages array when the team has no packages', function () {
    $team = Team::factory()->create();
    $plainToken = CatalogToken::generateToken();
    CatalogToken::factory()->create([
        'team_id' => $team->id,
        'token_hash' => CatalogToken::hashToken($plainToken),
    ]);

    $response = $this->getJson('/synopkghub/catalog?token='.$plainToken);

    $response->assertSuccessful()
        ->assertJson([
            'packages' => [],
            'keyrings' => [],
        ]);
});
