<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\AuthorizeApp;
use Perspikapps\LaravelGithubApp\Actions\HandleInstallation;
use Perspikapps\LaravelGithubApp\Actions\ResolveAccountTarget;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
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

    return $user;
}

/**
 * Connect a GitHub account as the user, through the OAuth callback Action.
 */
function connectGithub(GithubApp $app, User $user, int $githubId): void
{
    test()->githubId = $githubId;
    session()->put('github_app_registration_token:state', ['app_id' => $app->id]);

    app(AuthorizeApp::class)->handle('code', 'state', $user);
}

/**
 * @return array<int, int>
 */
function visibleTargets(User $user): array
{
    return GithubTarget::visibleForTenant($user->ownedTeams()->first())->orderBy('id')->pluck('id')->all();
}

beforeEach(function () {
    $this->app1 = GithubApp::create(['id' => 1, 'name' => 'App', 'client_id' => 'client', 'client_secret' => 'secret']);
    $this->installed = false;

    // GitHub answers for the account being connected, and lists the organisation's
    // installation once the app is installed there.
    Http::fake([
        '*login/oauth*' => Http::response('access_token=token'),
        'api.github.com/user' => fn () => Http::response(['id' => $this->githubId, 'login' => "user-{$this->githubId}", 'type' => 'User']),
        '*user/installations*' => fn () => Http::response([
            'installations' => $this->installed ? [['id' => 9, 'account' => ORG_ACCOUNT]] : [],
        ]),
    ]);
});

it('gives an unowned organisation to the user and leaves an owned one alone', function () {
    [$first, $second] = User::factory()->count(2)->create();
    $action = app(ResolveAccountTarget::class);

    expect($action->handle(1, ORG_ACCOUNT, null)->owner_id)->toBeNull()
        ->and($action->handle(1, ORG_ACCOUNT, $first->id)->owner_id)->toBe($first->id)
        ->and($action->handle(1, ORG_ACCOUNT, $second->id)->owner_id)->toBe($first->id);
});

it('never gives a personal account to someone who only has access to it', function () {
    $user = User::factory()->create();

    $target = app(ResolveAccountTarget::class)->handle(1, ['id' => 30, 'login' => 'bob', 'type' => 'User'], $user->id);

    expect($target->owner_id)->toBeNull();
});

it('does not give away an organisation that belongs to another app', function () {
    GithubApp::create(['id' => 2, 'name' => 'Other', 'client_id' => 'other', 'client_secret' => 'secret']);
    $user = User::factory()->create();
    app(ResolveAccountTarget::class)->handle(2, ORG_ACCOUNT, null);

    expect(app(ResolveAccountTarget::class)->handle(1, ORG_ACCOUNT, $user->id)->owner_id)->toBeNull();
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

    connectGithub($this->app1, $owner, 10);

    expect(GithubTarget::visibleForTenant($team)->pluck('id')->all())->toBe([10]);
});
