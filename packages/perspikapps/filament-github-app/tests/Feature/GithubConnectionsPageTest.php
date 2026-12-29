<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function enableGithubAppFor(GithubApp $app, Team $team): void
{
    GithubAppVisibility::create([
        'github_app_id' => $app->id, 'tenant_type' => $team->getMorphClass(), 'tenant_id' => $team->id, 'enabled' => true,
    ]);
}

function connectAccountWithRepository(int $id, string $type, string $login, ?User $owner): void
{
    GithubTarget::create([
        'id' => $id, 'app_id' => 1, 'owner_id' => $owner?->id, 'github_target_type' => $type, 'github_target_login' => $login,
    ]);
    GithubAppInstallation::create(['id' => $id, 'target_id' => $id, 'target_login' => $login, 'status' => 'active']);
    GithubRepository::create(['installation_id' => $id, 'name' => 'private', 'full_name' => "{$login}/private"]);
}

beforeEach(function () {
    Http::fake();
    $this->withoutVite();

    // Two teams use the same app.
    $this->app1 = GithubApp::create(['id' => 1, 'name' => 'Shared App', 'client_id' => 'client', 'client_secret' => 'secret']);
    $this->alice = User::factory()->withPersonalTeam()->create();
    $this->bob = User::factory()->withPersonalTeam()->create();
    $this->aliceTeam = $this->alice->ownedTeams()->first();
    $this->bobTeam = $this->bob->ownedTeams()->first();
    enableGithubAppFor($this->app1, $this->aliceTeam);
    enableGithubAppFor($this->app1, $this->bobTeam);

    connectAccountWithRepository(10, 'user', 'alice', $this->alice);
    connectAccountWithRepository(11, 'organization', 'alice-org', $this->alice);
    connectAccountWithRepository(12, 'organization', 'unowned-org', null);
});

it('shows a team owner the accounts they connected', function () {
    $this->actingAs($this->alice->fresh())
        ->get("/app/{$this->aliceTeam->id}/github-connections")
        ->assertOk()
        ->assertSee('alice/private')
        ->assertSee('alice-org/private')
        ->assertDontSee('unowned-org');
});

it('shows a team member the accounts connected by a teammate', function () {
    $member = User::factory()->create();
    $this->aliceTeam->users()->attach($member, ['role' => 'editor']);

    $this->actingAs($member->fresh())
        ->get("/app/{$this->aliceTeam->id}/github-connections")
        ->assertOk()
        ->assertSee('alice/private');
});

it('hides accounts connected by people of other teams', function () {
    $this->actingAs($this->bob->fresh())
        ->get("/app/{$this->bobTeam->id}/github-connections")
        ->assertOk()
        ->assertSee('Connect Shared App')
        ->assertDontSee('alice/private')
        ->assertDontSee('alice-org')
        ->assertDontSee('unowned-org');
});

it('offers no connect button for an app without a client ID', function () {
    enableGithubAppFor(GithubApp::create(['id' => 2, 'name' => 'Unfinished App']), $this->bobTeam);

    $this->actingAs($this->bob->fresh())
        ->get("/app/{$this->bobTeam->id}/github-connections")
        ->assertOk()
        ->assertDontSee('Unfinished App');
});
