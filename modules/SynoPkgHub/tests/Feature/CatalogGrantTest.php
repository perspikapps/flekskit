<?php

use App\Models\Team;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('rejects a duplicate grant for the same repository and team', function () {
    $repo = PackageGitRepository::factory()->create();
    $grantedTeam = Team::factory()->create();

    CatalogGrant::factory()->create([
        'package_git_repository_id' => $repo->id,
        'granted_team_id' => $grantedTeam->id,
    ]);

    expect(fn () => CatalogGrant::factory()->create([
        'package_git_repository_id' => $repo->id,
        'granted_team_id' => $grantedTeam->id,
    ]))->toThrow(QueryException::class);
});

it('is deleted when its repository is deleted', function () {
    $repo = PackageGitRepository::factory()->create();
    $grant = CatalogGrant::factory()->create(['package_git_repository_id' => $repo->id]);

    $repo->delete();

    expect(CatalogGrant::find($grant->id))->toBeNull();
});

it('scopeVisibleForTeam includes the owning team', function () {
    $team = Team::factory()->create();
    $repo = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    expect(PackageGitRepository::visibleForTeam($team->id)->whereKey($repo->id)->exists())->toBeTrue();
});

it('scopeVisibleForTeam includes a team with an enabled grant', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();
    $repo = PackageGitRepository::factory()->create(['team_id' => $owningTeam->id]);

    CatalogGrant::factory()->create([
        'package_git_repository_id' => $repo->id,
        'granted_team_id' => $grantedTeam->id,
        'enabled' => true,
    ]);

    expect(PackageGitRepository::visibleForTeam($grantedTeam->id)->whereKey($repo->id)->exists())->toBeTrue();
});

it('scopeVisibleForTeam excludes a team with a disabled grant', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();
    $repo = PackageGitRepository::factory()->create(['team_id' => $owningTeam->id]);

    CatalogGrant::factory()->create([
        'package_git_repository_id' => $repo->id,
        'granted_team_id' => $grantedTeam->id,
        'enabled' => false,
    ]);

    expect(PackageGitRepository::visibleForTeam($grantedTeam->id)->whereKey($repo->id)->exists())->toBeFalse();
});

it('scopeVisibleForTeam excludes a third-party team with no grant at all', function () {
    $owningTeam = Team::factory()->create();
    $thirdPartyTeam = Team::factory()->create();
    $repo = PackageGitRepository::factory()->create(['team_id' => $owningTeam->id]);

    expect(PackageGitRepository::visibleForTeam($thirdPartyTeam->id)->whereKey($repo->id)->exists())->toBeFalse();
});
