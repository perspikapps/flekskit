<?php

use App\Models\Team;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('saves a github repository against the team', function () {
    $team = Team::factory()->create();

    $repo = PackageGitRepository::create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
        'name' => 'My Package',
    ]);

    expect($repo)->toBeInstanceOf(PackageGitRepository::class)
        ->and($repo->team_id)->toBe($team->id)
        ->and($repo->url)->toBe('https://github.com/owner/my-package')
        ->and($repo->name)->toBe('My Package');

    $this->assertDatabaseHas('synopkg_github_repositories', [
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
    ]);
});

it('rejects a duplicate url within the same team', function () {
    $team = Team::factory()->create();

    PackageGitRepository::create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
    ]);

    expect(fn () => PackageGitRepository::create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
    ]))->toThrow(QueryException::class);
});

it('allows the same repository url to be declared by another team', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $url = 'https://github.com/owner/shared-package';

    PackageGitRepository::create(['team_id' => $teamA->id, 'url' => $url]);
    PackageGitRepository::create(['team_id' => $teamB->id, 'url' => $url]);

    expect(PackageGitRepository::where('url', $url)->count())->toBe(2);

    $this->assertDatabaseHas('synopkg_github_repositories', ['team_id' => $teamA->id, 'url' => $url]);
    $this->assertDatabaseHas('synopkg_github_repositories', ['team_id' => $teamB->id, 'url' => $url]);
});

it('retrieves github repositories through team relationship', function () {
    $team = Team::factory()->create();

    PackageGitRepository::create(['team_id' => $team->id, 'url' => 'https://github.com/owner/repo-one']);
    PackageGitRepository::create(['team_id' => $team->id, 'url' => 'https://github.com/owner/repo-two']);

    expect($team->githubRepositories)->toHaveCount(2);
});
