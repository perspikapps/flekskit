<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubTargetResource\Pages\ListGithubTargets;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Http::fake();
    $this->withoutVite();

    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $this->actingAs($admin->fresh());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    GithubApp::create(['id' => 1, 'name' => 'App', 'slug' => 'app', 'client_id' => 'client', 'client_secret' => 'secret', 'webhook_secret' => 'secret', 'private_key' => 'key']);
    $this->target = GithubTarget::create([
        'id' => 500, 'app_id' => 1, 'github_target_type' => 'user', 'github_target_login' => 'octocat',
        'access_token' => 'target-access-token', 'refresh_token' => 'target-refresh-token',
    ]);
    GithubAppInstallation::create([
        'id' => 900, 'target_id' => 500, 'target_login' => 'octocat', 'status' => 'active',
        'access_token' => 'install-access-token', 'refresh_token' => 'install-refresh-token',
    ]);
    GithubRepository::create(['installation_id' => 900, 'name' => 'repo', 'full_name' => 'octocat/repo']);
    GithubWebhookLog::forceCreate(['id' => 1, 'app_id' => 1, 'installation_id' => 900, 'event_type' => 'push', 'delivery_id' => 'd1', 'payload' => ['x' => 1]]);

    $this->team = Team::factory()->create();
    $this->visibility = GithubAppVisibility::create([
        'github_app_id' => 1, 'tenant_type' => $this->team->getMorphClass(), 'tenant_id' => $this->team->id, 'enabled' => true,
    ]);
});

it('opens every admin page without exposing a stored token', function (string $path) {
    $this->get("/admin/{$path}")
        ->assertOk()
        ->assertDontSee('-access-token')
        ->assertDontSee('-refresh-token');
})->with([
    'github-apps',
    'github-apps/1/edit',
    'github-targets',
    'github-targets/500',
    'github-app-installations',
    'github-app-installations/900',
    'github-repositories',
    'github-webhook-events',
    'github-webhook-events/1',
]);

it('refuses the admin pages to a non-administrator', function () {
    $this->actingAs(User::factory()->create()->fresh())->get('/admin/github-apps')->assertForbidden();
});

it('limits an app to the teams chosen on its page', function () {
    $added = Team::factory()->create();
    $never = Team::factory()->create();

    Livewire::test(EditGithubApp::class, ['record' => 1])
        ->fillForm(['visibility' => 'private'])
        ->assertFormSet(['team_ids' => [$this->team->id]])
        ->fillForm(['team_ids' => [$added->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(GithubApp::find(1)->visibility)->toBe('private')
        ->and(GithubApp::visibleForTenant($added)->count())->toBe(1)
        ->and(GithubApp::visibleForTenant($this->team)->count())->toBe(0)
        ->and(GithubApp::visibleForTenant($never)->count())->toBe(0);
});

it('hides the team list for an app open to every team, and keeps the list for later', function () {
    Livewire::test(EditGithubApp::class, ['record' => 1])
        ->fillForm(['visibility' => 'public'])
        ->assertFormFieldIsHidden('team_ids')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(GithubApp::find(1)->visibility)->toBe('public')
        ->and($this->visibility->fresh()->enabled)->toBeTrue()
        ->and(GithubApp::visibleForTenant(Team::factory()->create())->count())->toBe(1);
});

it('filters targets by account type', function () {
    $organization = GithubTarget::create(['id' => 501, 'app_id' => 1, 'github_target_type' => 'organization', 'github_target_login' => 'acme']);

    $page = Livewire::test(ListGithubTargets::class);

    // The offered values must be the ones stored in the database.
    expect(array_keys($page->instance()->getTable()->getFilter('github_target_type')->getOptions()))
        ->toBe(['user', 'organization']);

    $page->filterTable('github_target_type', 'organization')
        ->assertCanSeeTableRecords([$organization])
        ->assertCanNotSeeTableRecords([$this->target]);
});
