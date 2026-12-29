<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\AuthorizeApp;
use Perspikapps\LaravelGithubApp\Actions\DisconnectAccount;
use Perspikapps\LaravelGithubApp\Actions\GetAuthorizationUrl;
use Perspikapps\LaravelGithubApp\Actions\HandleInstallation;
use Perspikapps\LaravelGithubApp\Actions\ResolveAccountTarget;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppManager;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

const ORG_ACCOUNT = ['id' => 20, 'login' => 'acme', 'type' => 'Organization'];

/**
 * A user with a team of their own that has the app enabled.
 */
function userWithApp(GithubApp $app): User
{
    $user = User::factory()->withPersonalTeam()->create();
    (new SetGithubAppVisibility)->handle($app->id, $user->ownedTeams()->first(), true);
    $user->switchTeam($user->ownedTeams()->first());

    return $user;
}

/**
 * Connect a GitHub account as the user, through the OAuth callback Action.
 */
function connectGithub(GithubApp $app, User $user, int $githubId): void
{
    test()->githubId = $githubId;
    test()->actingAs($user);
    app(GetAuthorizationUrl::class)->handle($app->id, 'state');

    app(AuthorizeApp::class)->handle('code', 'state', $user);
}

/**
 * @return array<int, int>
 */
function visibleTargets(User $user): array
{
    test()->actingAs($user);

    return GithubTarget::visibleForTenant($user->currentTeam)->orderBy('id')->pluck('id')->all();
}

beforeEach(function () {
    $this->app1 = GithubApp::create(['id' => 1, 'name' => 'App', 'client_id' => 'client', 'client_secret' => 'secret']);
    $this->installed = false;

    // GitHub answers for the account being connected, and lists the organisation's
    // installation once the app is installed there.
    Http::fake([
        '*/grant' => fn () => Http::response(null, $this->revokeStatus),
        '*login/oauth*' => Http::response('access_token=token'),
        'api.github.com/user' => fn () => Http::response(['id' => $this->githubId, 'login' => "user-{$this->githubId}", 'type' => 'User']),
        '*user/installations*' => fn () => Http::response([
            'installations' => $this->installed ? [['id' => 9, 'account' => ORG_ACCOUNT]] : [],
        ]),
    ]);
});

it('gives an unowned organisation to the user and leaves an owned one alone', function () {
    [$first, $second] = User::factory()->count(2)->create()->map(fn (User $user) => new GithubTarget(['owner_id' => $user->id, 'tenant_type' => 'team', 'tenant_id' => $user->id]));
    $action = app(ResolveAccountTarget::class);

    expect($action->handle(1, ORG_ACCOUNT, null)->owner_id)->toBeNull()
        ->and($action->handle(1, ORG_ACCOUNT, $first)->only(['owner_id', 'tenant_id']))->toBe(['owner_id' => $first->owner_id, 'tenant_id' => $first->tenant_id])
        ->and($action->handle(1, ORG_ACCOUNT, $second)->owner_id)->toBe($first->owner_id);
});

it('never gives a personal account to someone who only has access to it', function () {
    $user = User::factory()->create();

    $target = app(ResolveAccountTarget::class)->handle(1, ['id' => 30, 'login' => 'bob', 'type' => 'User'], new GithubTarget(['owner_id' => $user->id]));

    expect($target->owner_id)->toBeNull();
});

it('does not give away an organisation that belongs to another app', function () {
    GithubApp::create(['id' => 2, 'name' => 'Other', 'client_id' => 'other', 'client_secret' => 'secret']);
    $user = User::factory()->create();
    app(ResolveAccountTarget::class)->handle(2, ORG_ACCOUNT, null);

    expect(app(ResolveAccountTarget::class)->handle(1, ORG_ACCOUNT, new GithubTarget(['owner_id' => $user->id]))->owner_id)->toBeNull();
});

it('shows a team owner their own account and hides it from other teams', function () {
    $owner = userWithApp($this->app1);
    $stranger = userWithApp($this->app1);

    connectGithub($this->app1, $owner, 10);

    expect(visibleTargets($owner))->toBe([10])
        ->and(visibleTargets($stranger))->toBe([]);
});

it('hides an account that nobody connected from every team', function () {
    $user = userWithApp($this->app1);

    app(HandleInstallation::class)->handle($this->app1, ['installation' => ['id' => 9, 'account' => ORG_ACCOUNT]], 'created');

    expect(GithubTarget::find(20))->not->toBeNull()
        ->and(visibleTargets($user))->toBe([]);
});

it('shows an organisation to the teams of the connected user who installed the app on it', function () {
    $owner = userWithApp($this->app1);
    $stranger = userWithApp($this->app1);
    connectGithub($this->app1, $owner, 10);

    app(HandleInstallation::class)->handle($this->app1, [
        'installation' => ['id' => 9, 'account' => ORG_ACCOUNT],
        'sender' => ['id' => 10],
    ], 'created');

    expect(visibleTargets($owner))->toBe([10, 20])
        ->and(visibleTargets($stranger))->toBe([]);
});

it('shows an organisation installed before anyone connected once a member connects or reconnects', function (bool $alreadyConnected) {
    $owner = userWithApp($this->app1);

    if ($alreadyConnected) {
        connectGithub($this->app1, $owner, 10);
    }

    app(HandleInstallation::class)->handle($this->app1, ['installation' => ['id' => 9, 'account' => ORG_ACCOUNT]], 'created');
    $this->installed = true;
    connectGithub($this->app1, $owner, 10);

    expect(visibleTargets($owner))->toBe([10, 20])
        ->and(GithubAppInstallation::find(9)->target_id)->toBe(20);
})->with(['connects' => false, 'reconnects' => true]);

it('keeps an organisation with the first user who connected it', function () {
    $first = userWithApp($this->app1);
    $second = userWithApp($this->app1);
    $this->installed = true;

    connectGithub($this->app1, $first, 10);
    connectGithub($this->app1, $second, 11);

    expect(visibleTargets($first))->toBe([10, 20])
        ->and(visibleTargets($second))->toBe([11]);
});

it('still accepts a single relation name in the published config', function () {
    config(['github-app.tenant_relation' => 'teams']);
    $owner = userWithApp($this->app1);
    $team = Team::factory()->create();
    $team->users()->attach($owner, ['role' => 'editor']);
    (new SetGithubAppVisibility)->handle(1, $team, true);
    $owner->switchTeam($team);

    connectGithub($this->app1, $owner, 10);

    expect(GithubTarget::visibleForTenant($team)->pluck('id')->all())->toBe([10]);
});

it('shares what is connected in a team with that team only, organisations included', function () {
    $owner = userWithApp($this->app1);
    $colleague = userWithApp($this->app1);
    [$team, $otherTeam] = Team::factory()->count(2)->create(['personal_team' => false]);

    foreach ([$team, $otherTeam] as $shared) {
        $shared->users()->attach([$owner->id, $colleague->id], ['role' => 'editor']);
        (new SetGithubAppVisibility)->handle(1, $shared, true);
    }

    $this->installed = true;
    $owner->switchTeam($team);
    connectGithub($this->app1, $owner, 10);

    $seen = fn (User $user, Team $in): array => tap($user)->switchTeam($in) ? visibleTargets($user) : [];

    expect($seen($colleague, $team))->toBe([10, 20])
        ->and($seen($owner, $otherTeam))->toBe([])
        ->and($seen($owner, $owner->personalTeam()))->toBe([]);

    // Connecting again from the other team moves the account and its organisation there.
    $owner->switchTeam($otherTeam);
    connectGithub($this->app1, $owner, 10);

    expect($seen($colleague, $otherTeam))->toBe([10, 20])
        ->and($seen($colleague, $team))->toBe([]);

    // Leaving the team takes the connection away from it.
    $otherTeam->users()->detach($owner);

    expect($seen($colleague, $otherTeam))->toBe([]);
});

it('keeps what is connected in a personal space to its owner, even when others are invited to it', function () {
    $owner = userWithApp($this->app1);
    $guest = userWithApp($this->app1);
    $owner->personalTeam()->users()->attach($guest, ['role' => 'editor']);
    $this->installed = true;

    connectGithub($this->app1, $owner, 10);
    expect(visibleTargets($owner))->toBe([10, 20]);

    $guest->switchTeam($owner->personalTeam());
    expect(visibleTargets($guest))->toBe([]);

    auth()->logout();
    expect(GithubTarget::visibleForTenant($owner->personalTeam())->count())->toBe(0);
});

it('shows an account connected before tenants were recorded to its owner only', function () {
    $owner = userWithApp($this->app1);
    $colleague = userWithApp($this->app1);
    $team = Team::factory()->create(['personal_team' => false]);
    $team->users()->attach([$owner->id, $colleague->id], ['role' => 'editor']);
    (new SetGithubAppVisibility)->handle(1, $team, true);
    GithubTarget::create(['id' => 10, 'app_id' => 1, 'owner_id' => $owner->id]);

    $owner->switchTeam($team);
    $colleague->switchTeam($team);

    expect(visibleTargets($owner))->toBe([10])
        ->and(visibleTargets($colleague))->toBe([]);
});

it('gives the connection to the team in use when the link was made, not when GitHub answers', function () {
    $owner = userWithApp($this->app1);
    $team = Team::factory()->create(['personal_team' => false]);
    $team->users()->attach($owner, ['role' => 'editor']);
    $this->actingAs($owner);
    $this->githubId = 10;

    app(GetAuthorizationUrl::class)->handle(1, 'state');
    $owner->switchTeam($team);
    app(AuthorizeApp::class)->handle('code', 'state', $owner);

    expect(GithubTarget::find(10)->tenant_id)->toBe($owner->personalTeam()->id);
});

it('works per person, without teams, when the Jetstream team feature is off', function () {
    $owner = userWithApp($this->app1);
    $colleague = userWithApp($this->app1);
    $team = $owner->currentTeam;
    GithubTarget::create(['id' => 11, 'app_id' => 1, 'owner_id' => $owner->id, 'tenant_type' => $team->getMorphClass(), 'tenant_id' => $team->id]);

    config(['jetstream.features' => []]);
    expect(GithubAppManager::tenantModel())->toBeNull();

    $this->installed = true;
    connectGithub($this->app1, $owner, 10);
    GithubApp::create(['id' => 2, 'name' => 'Not enabled for any team', 'client_id' => 'other', 'client_secret' => 'secret']);

    expect(GithubTarget::find(10)->tenant_id)->toBeNull()
        ->and(GithubApp::visibleForTenant(null)->count())->toBe(2)
        ->and(GithubTarget::visibleForTenant(null)->orderBy('id')->pluck('id')->all())->toBe([10, 11, 20]);

    $this->actingAs($colleague);
    expect(GithubTarget::visibleForTenant(null)->count())->toBe(0);

    auth()->logout();
    expect(GithubTarget::visibleForTenant(null)->count())->toBe(0);
});

it('keeps teams on for a tenant model that is not a Jetstream team, and shows nothing without a tenant', function () {
    $this->actingAs(userWithApp($this->app1));
    config(['jetstream.features' => [], 'github-app.tenant_model' => User::class]);

    expect(GithubAppManager::tenantModel())->toBe(User::class)
        ->and(GithubApp::visibleForTenant(null)->count())->toBe(0)
        ->and(GithubTarget::visibleForTenant(null)->count())->toBe(0);
});

it('disconnects an account: revokes it on GitHub, hides it with its organisations, and allows connecting again', function () {
    $owner = userWithApp($this->app1);
    $other = userWithApp($this->app1);
    $this->installed = true;
    connectGithub($this->app1, $owner, 10);
    GithubTarget::create(['id' => 21, 'app_id' => 1, 'owner_id' => $other->id, 'tenant_type' => $other->currentTeam->getMorphClass(), 'tenant_id' => $other->currentTeam->id, 'github_target_type' => 'organization']);
    $this->revokeStatus = 204;

    app(DisconnectAccount::class)->handle(GithubTarget::find(10));

    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE'
        && $request->url() === 'https://api.github.com/applications/client/grant'
        && $request['access_token'] === 'token'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('client:secret')));

    expect(GithubTarget::find(10)->only(['owner_id', 'tenant_id', 'access_token', 'refresh_token']))->each->toBeNull()
        ->and(visibleTargets($owner))->toBe([])
        ->and(visibleTargets($other))->toBe([21])
        ->and(GithubAppInstallation::find(9)->target->app->id)->toBe(1);

    connectGithub($this->app1, $owner, 10);
    expect(visibleTargets($owner))->toBe([10, 20]);
});

it('disconnects an account whose token GitHub no longer knows, but changes nothing when GitHub fails', function () {
    $owner = userWithApp($this->app1);
    connectGithub($this->app1, $owner, 10);

    $this->revokeStatus = 500;
    expect(fn () => app(DisconnectAccount::class)->handle(GithubTarget::find(10)))->toThrow(RuntimeException::class)
        ->and(GithubTarget::find(10)->access_token)->toBe('token')
        ->and(visibleTargets($owner))->toBe([10]);

    $this->revokeStatus = 404;
    app(DisconnectAccount::class)->handle(GithubTarget::find(10));
    expect(GithubTarget::find(10)->access_token)->toBeNull();
});

it('lets only the person who connected an account, or an administrator, disconnect it', function () {
    $owner = userWithApp($this->app1);
    $this->installed = true;
    connectGithub($this->app1, $owner, 10);
    $admin = User::factory()->create(['is_admin' => true]);

    expect($owner->can('disconnect', GithubTarget::find(10)))->toBeTrue()
        ->and($admin->can('disconnect', GithubTarget::find(10)))->toBeTrue()
        ->and(userWithApp($this->app1)->can('disconnect', GithubTarget::find(10)))->toBeFalse()
        ->and($owner->can('disconnect', GithubTarget::find(20)))->toBeFalse()
        ->and(fn () => app(DisconnectAccount::class)->handle(GithubTarget::find(20)))->toThrow(InvalidArgumentException::class);
});
