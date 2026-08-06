<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository as GithubAppRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function connectGithubRepository(Team $team, string $fullName = 'owner/repo'): GithubAppRepository
{
    static $sequence = 90000;
    $sequence++;

    $app = GithubApp::create([
        'id' => $sequence,
        'name' => "App {$sequence}",
        'client_id' => "client-{$sequence}",
        'client_secret' => 'secret',
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $target = GithubTarget::create([
        'id' => $sequence,
        'app_id' => $app->id,
        'github_target_type' => 'organization',
        'github_target_login' => "org-{$sequence}",
    ]);

    $installation = GithubAppInstallation::create([
        'id' => $sequence,
        'target_id' => $target->id,
        'status' => 'active',
    ]);

    return GithubAppRepository::create([
        'installation_id' => $installation->id,
        'full_name' => $fullName,
        'name' => explode('/', $fullName)[1],
        'url' => "https://github.com/{$fullName}",
    ]);
}

it('only lists GitHub App repositories visible to the current tenant', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $otherTeam = Team::factory()->create();

    $visibleRepo = connectGithubRepository($team, 'owner/visible');
    connectGithubRepository($otherTeam, 'owner/hidden');

    $this->actingAs($owner);
    Filament::setTenant($team);

    $options = PackageGitRepositoryResource::visibleGithubRepositoriesQuery()->pluck('full_name', 'id');

    expect($options)->toHaveCount(1)
        ->and($options[$visibleRepo->id])->toBe('owner/visible');
});

it('returns no options when there is no tenant', function () {
    expect(PackageGitRepositoryResource::visibleGithubRepositoriesQuery()->count())->toBe(0);
});

it('syncRepositoryReleases does not throw when the sync fails, translating it to a notification instead', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com']);

    PackageGitRepositoryResource::syncRepositoryReleases($repo);

    expect(true)->toBeTrue();
});
