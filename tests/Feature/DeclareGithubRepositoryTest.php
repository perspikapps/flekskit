<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\SynoPkgHub\Models\GithubRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('saves a github repository against the team', function () {
    $team = Team::factory()->create();

    $repo = GithubRepository::create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
        'name' => 'My Package',
    ]);

    expect($repo)->toBeInstanceOf(GithubRepository::class)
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

    GithubRepository::create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
    ]);

    expect(fn () => GithubRepository::create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/my-package',
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

it('allows the same repository url to be declared by another team', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $url = 'https://github.com/owner/shared-package';

    GithubRepository::create(['team_id' => $teamA->id, 'url' => $url]);
    GithubRepository::create(['team_id' => $teamB->id, 'url' => $url]);

    expect(GithubRepository::where('url', $url)->count())->toBe(2);

    $this->assertDatabaseHas('synopkg_github_repositories', ['team_id' => $teamA->id, 'url' => $url]);
    $this->assertDatabaseHas('synopkg_github_repositories', ['team_id' => $teamB->id, 'url' => $url]);
});

it('retrieves github repositories through team relationship', function () {
    $team = Team::factory()->create();

    GithubRepository::create(['team_id' => $team->id, 'url' => 'https://github.com/owner/repo-one']);
    GithubRepository::create(['team_id' => $team->id, 'url' => 'https://github.com/owner/repo-two']);

    expect($team->githubRepositories)->toHaveCount(2);
});
