<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\CreatePackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\ListPackageGitRepositories;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages\ViewPackageGitRepository;
use Modules\SynoPkgHub\Jobs\ImportPackageJob;
use Modules\SynoPkgHub\Models\ImportLog;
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

it('lists repositories from a user-type target regardless of the authorising user\'s team membership', function () {
    // Mirrors GithubConnectionsPage::mount(): visibility is driven entirely by
    // GithubAppVisibility for the tenant, not by whether the OAuth-authorising
    // user happens to belong to that team.
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $unrelatedUser = User::factory()->create();

    $app = GithubApp::create([
        'id' => 95000,
        'name' => 'User App',
        'client_id' => 'client-95000',
        'client_secret' => 'secret',
    ]);

    GithubAppVisibility::create([
        'github_app_id' => $app->id,
        'tenant_type' => $team->getMorphClass(),
        'tenant_id' => $team->id,
        'enabled' => true,
    ]);

    $target = GithubTarget::create([
        'id' => 95000,
        'app_id' => $app->id,
        'owner_id' => $unrelatedUser->id,
        'github_target_type' => 'user',
        'github_target_login' => 'unrelated-user',
    ]);

    $installation = GithubAppInstallation::create([
        'id' => 95000,
        'target_id' => $target->id,
        'status' => 'active',
    ]);

    $repo = GithubAppRepository::create([
        'installation_id' => $installation->id,
        'full_name' => 'owner/personal-repo',
        'name' => 'personal-repo',
        'url' => 'https://github.com/owner/personal-repo',
    ]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    $options = PackageGitRepositoryResource::visibleGithubRepositoriesQuery()->pluck('full_name', 'id');

    expect($options)->toHaveCount(1)
        ->and($options[$repo->id])->toBe('owner/personal-repo');
});

it('returns no options when there is no tenant', function () {
    expect(PackageGitRepositoryResource::visibleGithubRepositoriesQuery()->count())->toBe(0);
});

it('syncRepositoryReleases does not throw when the sync fails, translating it to a notification instead', function () {
    $repo = PackageGitRepository::factory()->create(['url' => 'https://github.com']);

    PackageGitRepositoryResource::syncRepositoryReleases($repo);

    expect(true)->toBeTrue();
});

it('automatically triggers a release sync right after a repository is declared via the create page', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $githubRepo = connectGithubRepository($team, 'owner/repo');

    $this->actingAs($owner);
    Filament::setTenant($team);

    Queue::fake();
    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0', 'assets' => [
                ['id' => 1, 'name' => 'pkg_x64.spk', 'browser_download_url' => 'https://example.test/pkg_x64.spk'],
            ]],
        ], 200),
    ]);

    Livewire::test(CreatePackageGitRepository::class)
        ->fillForm([
            'github_repository_id' => $githubRepo->id,
            'name' => 'My Repo',
            'watch_enabled' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $team->id
        && $job->releaseTag === 'v1.0.0');
});

it('view page sync releases action dispatches an import job for the owner', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repo = PackageGitRepository::factory()->create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/repo',
    ]);

    $this->actingAs($owner);
    Filament::setTenant($team);

    Queue::fake();
    Http::fake([
        'api.github.com/repos/*/releases' => Http::response([
            ['tag_name' => 'v1.0.0', 'assets' => [
                ['id' => 1, 'name' => 'pkg_x64.spk', 'browser_download_url' => 'https://example.test/pkg_x64.spk'],
            ]],
        ], 200),
    ]);

    Livewire::test(ViewPackageGitRepository::class, ['record' => $repo->getRouteKey()])
        ->callAction('syncReleases');

    Queue::assertPushed(ImportPackageJob::class, fn ($job) => $job->teamId === $team->id
        && $job->releaseTag === 'v1.0.0');
});

it('hides the view page sync releases action from non-owner team members', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $repo = PackageGitRepository::factory()->create([
        'team_id' => $team->id,
        'url' => 'https://github.com/owner/repo',
    ]);

    $this->actingAs($member);
    Filament::setTenant($team);

    Livewire::test(ViewPackageGitRepository::class, ['record' => $repo->getRouteKey()])
        ->assertActionHidden('syncReleases');
});

it('shows how many imports each repository had', function () {
    $team = Team::factory()->create();
    $repository = PackageGitRepository::factory()->create(['team_id' => $team->id]);
    ImportLog::factory()->count(2)->create(['github_repository_id' => $repository->id, 'team_id' => $team->id]);

    $this->actingAs($team->owner);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($team);

    Livewire::test(ListPackageGitRepositories::class)
        ->assertTableColumnStateSet('import_logs_count', 2, $repository);
});
