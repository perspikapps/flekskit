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

function connectAccountWithRepository(int $id, string $type, string $login, ?User $owner, ?Team $team): void
{
    GithubTarget::create([
        'id' => $id, 'app_id' => 1, 'owner_id' => $owner?->id, 'github_target_type' => $type, 'github_target_login' => $login,
        'tenant_type' => $team?->getMorphClass(), 'tenant_id' => $team?->id,
    ]);
    GithubAppInstallation::create(['id' => $id, 'target_id' => $id, 'target_login' => $login, 'status' => 'active']);
    GithubRepository::create(['installation_id' => $id, 'name' => 'private', 'full_name' => "{$login}/private"]);
}

beforeEach(function () {
    Http::fake();
    $this->withoutVite();

    // Alice owns a personal space and two shared teams. Bob is a member of all three.
    $app = GithubApp::create(['id' => 1, 'name' => 'Shared App', 'client_id' => 'client', 'client_secret' => 'secret']);
    $this->alice = User::factory()->withPersonalTeam()->create();
    $this->bob = User::factory()->withPersonalTeam()->create();
    $this->personal = $this->alice->ownedTeams()->first();
    [$this->shared, $this->other] = Team::factory()->count(2)->create(['user_id' => $this->alice->id, 'personal_team' => false]);

    foreach ([$this->personal, $this->shared, $this->other] as $team) {
        $team->users()->attach($this->bob, ['role' => 'editor']);
        enableGithubAppFor($app, $team);
    }

    $this->openConnections = fn (User $user, Team $team) => $this->actingAs($user->fresh())
        ->get("/app/{$team->id}/github-connections")
        ->assertOk();

    connectAccountWithRepository(10, 'user', 'alice', $this->alice, $this->personal);
    connectAccountWithRepository(11, 'organization', 'acme', $this->alice, $this->shared);
    connectAccountWithRepository(12, 'organization', 'unowned', null, null);
});

it('shows an account connected in a shared team to its members, and in that team only', function () {
    foreach ([$this->alice, $this->bob] as $user) {
        ($this->openConnections)($user, $this->shared)
            ->assertSee('acme/private')
            ->assertDontSee('alice/private')
            ->assertDontSee('unowned/private');

        ($this->openConnections)($user, $this->other)
            ->assertSee('Connect Shared App')
            ->assertDontSee('/private');
    }
});

it('shows an account connected in a personal space to its owner only', function () {
    ($this->openConnections)($this->alice, $this->personal)
        ->assertSee('alice/private')
        ->assertDontSee('acme/private');

    ($this->openConnections)($this->bob, $this->personal)
        ->assertSee('Connect Shared App')
        ->assertDontSee('/private');
});

it('tells the user who will see the account', function () {
    ($this->openConnections)($this->alice, $this->personal)->assertSee('Only you will see');
    ($this->openConnections)($this->alice, $this->shared)->assertSee("Everyone in {$this->shared->name} will see");
});

it('connects the account to the team whose page is open', function () {
    // Alice was last working in the personal space.
    $this->alice->switchTeam($this->personal);

    $html = ($this->openConnections)($this->alice, $this->shared)->getContent();
    preg_match('/[?;]state=([0-9a-f]+)/', $html, $state);

    expect(session("github_app_registration_token:{$state[1]}"))
        ->tenant_type->toBe($this->shared->getMorphClass())
        ->tenant_id->toBe($this->shared->id);
});

it('offers no connect button for an app without a client ID', function () {
    enableGithubAppFor(GithubApp::create(['id' => 2, 'name' => 'Unfinished App']), $this->shared);

    ($this->openConnections)($this->alice, $this->shared)->assertDontSee('Unfinished App');
});
