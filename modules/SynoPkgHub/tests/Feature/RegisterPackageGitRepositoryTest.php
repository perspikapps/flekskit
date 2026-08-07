<?php

use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Actions\RegisterPackageGitRepository;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('declares a repository from a connected GitHub App repository', function () {
    $team = Team::factory()->create();
    $githubRepo = GithubAppRepository::create([
        'full_name' => 'owner/repo',
        'name' => 'repo',
        'url' => 'https://github.com/owner/repo',
    ]);

    $repository = (new RegisterPackageGitRepository)->handle($team->id, $githubRepo->id, null, true);

    expect($repository->team_id)->toBe($team->id)
        ->and($repository->github_repository_id)->toBe($githubRepo->id)
        ->and($repository->url)->toBe('https://github.com/owner/repo')
        ->and($repository->name)->toBe('repo')
        ->and($repository->watch_enabled)->toBeTrue();
});

it('falls back to a constructed url and full_name when the GitHub App repository has none', function () {
    $team = Team::factory()->create();
    $githubRepo = GithubAppRepository::create(['full_name' => 'owner/no-url']);

    $repository = (new RegisterPackageGitRepository)->handle($team->id, $githubRepo->id, 'Custom Name', false);

    expect($repository->url)->toBe('https://github.com/owner/no-url')
        ->and($repository->name)->toBe('Custom Name')
        ->and($repository->watch_enabled)->toBeFalse();
});

it('is idempotent for the same team and GitHub App repository', function () {
    $team = Team::factory()->create();
    $githubRepo = GithubAppRepository::create(['full_name' => 'owner/repo']);

    $first = (new RegisterPackageGitRepository)->handle($team->id, $githubRepo->id, null, true);
    $second = (new RegisterPackageGitRepository)->handle($team->id, $githubRepo->id, null, false);

    expect($second->id)->toBe($first->id)
        ->and($second->watch_enabled)->toBeFalse()
        ->and(PackageGitRepository::count())->toBe(1);
});
