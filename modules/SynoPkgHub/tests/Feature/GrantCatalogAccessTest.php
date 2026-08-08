<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\GrantCatalogAccess;
use Modules\SynoPkgHub\Models\CatalogGrant;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates an enabled grant for another team', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();
    $user = User::factory()->create();
    $repository = PackageGitRepository::factory()->create(['team_id' => $owningTeam->id]);

    $grant = (new GrantCatalogAccess)->handle($repository, $grantedTeam->id, $user->id);

    expect($grant)->toBeInstanceOf(CatalogGrant::class)
        ->and($grant->package_git_repository_id)->toBe($repository->id)
        ->and($grant->granted_team_id)->toBe($grantedTeam->id)
        ->and($grant->granted_by_user_id)->toBe($user->id)
        ->and($grant->enabled)->toBeTrue();
});

it('rejects granting a repository to its own owning team', function () {
    $team = Team::factory()->create();
    $repository = PackageGitRepository::factory()->create(['team_id' => $team->id]);

    expect(fn () => (new GrantCatalogAccess)->handle($repository, $team->id))
        ->toThrow(InvalidArgumentException::class);
});

it('re-enables a previously revoked grant instead of duplicating it', function () {
    $owningTeam = Team::factory()->create();
    $grantedTeam = Team::factory()->create();
    $repository = PackageGitRepository::factory()->create(['team_id' => $owningTeam->id]);

    $grant = CatalogGrant::factory()->create([
        'package_git_repository_id' => $repository->id,
        'granted_team_id' => $grantedTeam->id,
        'enabled' => false,
    ]);

    $reGranted = (new GrantCatalogAccess)->handle($repository, $grantedTeam->id);

    expect($reGranted->id)->toBe($grant->id)
        ->and($reGranted->enabled)->toBeTrue()
        ->and(CatalogGrant::count())->toBe(1);
});
