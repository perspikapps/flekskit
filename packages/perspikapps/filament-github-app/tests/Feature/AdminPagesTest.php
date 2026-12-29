<?php

use App\Models\Team;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\CreateGithubAppVisibility;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\EditGithubAppVisibility;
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

    GithubApp::create(['id' => 1, 'name' => 'App', 'slug' => 'app', 'client_id' => 'client', 'client_secret' => 'secret']);
    $this->target = GithubTarget::create([
        'id' => 500, 'app_id' => 1, 'github_target_type' => 'user', 'github_target_login' => 'octocat',
        'access_token' => 'target-access-token', 'refresh_token' => 'target-refresh-token',
    ]);
    GithubAppInstallation::create([
        'id' => 900, 'target_id' => 500, 'target_login' => 'octocat', 'status' => 'active',
        'access_token' => 'install-access-token', 'refresh_token' => 'install-refresh-token',
    ]);
    GithubRepository::create(['installation_id' => 900, 'name' => 'repo', 'full_name' => 'octocat/repo']);
    GithubWebhookLog::create(['id' => 1, 'app_id' => 1, 'installation_id' => 900, 'event_type' => 'push', 'delivery_id' => 'd1', 'payload' => ['x' => 1]]);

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
    'github-app-visibility',
    'github-app-visibility/create',
]);

it('opens the visibility edit page', function () {
    $this->get("/admin/github-app-visibility/{$this->visibility->id}/edit")->assertOk();
});

it('refuses the admin pages to a non-administrator', function () {
    $this->actingAs(User::factory()->create()->fresh())->get('/admin/github-apps')->assertForbidden();
});

it('creates a visibility record from the prefilled form', function () {
    $team = Team::factory()->create();

    Livewire::withQueryParams(['github_app_id' => 1])
        ->test(CreateGithubAppVisibility::class)
        ->assertFormSet(['github_app_id' => 1, 'enabled' => true])
        ->fillForm(['tenant_id' => $team->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(GithubApp::visibleForTenant($team)->pluck('id')->all())->toBe([1]);
});

it('refuses to move a visibility record to a team that already has one', function () {
    $other = Team::factory()->create();
    GithubAppVisibility::create([
        'github_app_id' => 1, 'tenant_type' => $other->getMorphClass(), 'tenant_id' => $other->id, 'enabled' => true,
    ]);

    Livewire::test(EditGithubAppVisibility::class, ['record' => $this->visibility->id])
        ->fillForm(['tenant_id' => $other->id])
        ->call('save')
        ->assertHasFormErrors(['tenant_id' => 'unique']);
});

it('saves a visibility record that keeps its team', function () {
    Livewire::test(EditGithubAppVisibility::class, ['record' => $this->visibility->id])
        ->fillForm(['enabled' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->visibility->fresh()->enabled)->toBeFalse();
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
