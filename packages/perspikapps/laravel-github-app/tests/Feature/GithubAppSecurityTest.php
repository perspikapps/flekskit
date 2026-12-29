<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelGithubApp\Actions\SetGithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->githubApp = GithubApp::create(['id' => 1, 'name' => 'App', 'client_id' => 'client', 'client_secret' => 'secret']);
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->installations = [];

    Http::fake([
        '*login/oauth*' => Http::response('access_token=token'),
        'api.github.com/user' => Http::response(['id' => 10, 'login' => 'bob', 'type' => 'User']),
        '*user/installations*' => fn () => Http::response(['installations' => $this->installations]),
    ]);
});

// ---------------------------------------------------------------------------
// Stored tokens
// ---------------------------------------------------------------------------

it('stores GitHub tokens encrypted and leaves them out of arrays', function () {
    $target = GithubTarget::create(['id' => 10, 'app_id' => 1, 'access_token' => 'ghu_plain', 'refresh_token' => 'ghr_plain']);
    $row = DB::table('github_targets')->first();

    expect($row->access_token)->not->toContain('ghu_plain')
        ->and($row->refresh_token)->not->toContain('ghr_plain')
        ->and($target->fresh()->access_token)->toBe('ghu_plain')
        ->and($target->fresh()->toArray())->not->toHaveKeys(['access_token', 'refresh_token']);
});

it('encrypts the tokens already stored, once, and can go back', function () {
    DB::table('github_targets')->insert([
        ['id' => 10, 'app_id' => 1, 'access_token' => 'ghu_plain', 'refresh_token' => 'ghr_plain'],
        ['id' => 11, 'app_id' => 1, 'access_token' => null, 'refresh_token' => null],
    ]);
    $migration = require __DIR__.'/../../database/migrations/2026_12_29_000001_encrypt_github_tokens.php';

    $migration->up();
    $migration->up();

    expect(DB::table('github_targets')->find(10)->access_token)->not->toBe('ghu_plain')
        ->and(GithubTarget::find(10)->access_token)->toBe('ghu_plain')
        ->and(GithubTarget::find(10)->refresh_token)->toBe('ghr_plain')
        ->and(GithubTarget::find(11)->access_token)->toBeNull();

    $migration->down();

    expect(DB::table('github_targets')->find(10)->access_token)->toBe('ghu_plain');
});

// ---------------------------------------------------------------------------
// Connecting an account
// ---------------------------------------------------------------------------

it('sends GitHub a random state that works once', function () {
    $this->user->switchTeam($this->user->personalTeam());
    (new SetGithubAppVisibility)->handle(1, $this->user->currentTeam, true);
    $this->actingAs($this->user);
    $location = $this->get('/github-app/authorize/1')->headers->get('Location');
    parse_str(parse_url($location, PHP_URL_QUERY), $query);

    expect($query['state'])->toMatch('/^[0-9a-f]{32}$/')->not->toBe(session()->getId());

    $callback = '/github-app/callback?code=code&state='.$query['state'];
    $this->get($callback)->assertSuccessful()->assertSee('GitHub account connected');
    $this->get($callback)->assertUnprocessable();

    expect(GithubTarget::find(10)->owner_id)->toBe($this->user->id);
});

it('refuses to connect an app that is not enabled for the team, and stores nothing', function () {
    $this->githubApp->update(['visibility' => 'private']);
    $this->user->switchTeam($this->user->personalTeam());
    $this->actingAs($this->user);
    parse_str(parse_url($this->get('/github-app/authorize/1')->headers->get('Location'), PHP_URL_QUERY), $query);

    $this->get('/github-app/callback?code=code&state='.$query['state'])
        ->assertUnprocessable()
        ->assertSee('not enabled for your team');

    expect(GithubTarget::count())->toBe(0);
    Http::assertNothingSent();
});

// ---------------------------------------------------------------------------
// Coming back from an installation
// ---------------------------------------------------------------------------

it('stores an installation that GitHub lists for the connected user', function () {
    GithubTarget::create(['id' => 10, 'app_id' => 1, 'owner_id' => $this->user->id, 'access_token' => 'token']);
    $this->installations = [['id' => 9, 'account' => ['id' => 10, 'login' => 'bob', 'type' => 'User']]];

    $this->actingAs($this->user)->get('/github-app/register?installation_id=9')->assertSuccessful();

    expect(GithubAppInstallation::find(9)->only('target_id', 'status'))->toBe(['target_id' => 10, 'status' => 'active']);
});

it('changes nothing for an installation that GitHub does not confirm', function () {
    GithubTarget::create(['id' => 10, 'app_id' => 1, 'owner_id' => $this->user->id, 'access_token' => 'token']);
    GithubTarget::create(['id' => 20, 'app_id' => 1]);
    GithubAppInstallation::create(['id' => 5, 'target_id' => 20, 'status' => 'suspended']);
    GithubAppInstallation::create(['id' => 6, 'target_id' => 20, 'status' => 'active'])->delete();

    foreach ([5, 6, 777, 0] as $id) {
        $this->actingAs($this->user)->get("/github-app/register?installation_id={$id}")->assertUnprocessable();
    }

    expect(GithubAppInstallation::find(5)->status)->toBe('suspended')
        ->and(GithubAppInstallation::find(6))->toBeNull()
        ->and(GithubAppInstallation::withTrashed()->count())->toBe(2);
});

it('keeps an installation suspended when GitHub says it is, and reads every page', function () {
    $page = fn (int $from) => array_map(fn (int $id) => ['id' => $id, 'suspended_at' => $id === 101 ? '2026-01-01T00:00:00Z' : null, 'account' => ['id' => 10, 'type' => 'User']], range($from, min($from + 99, 101)));
    Http::swap(new Factory);
    Http::fake([
        '*user/installations*page=2' => Http::response(['installations' => $page(101)]),
        '*user/installations*' => Http::response(['installations' => $page(1)]),
    ]);

    GithubTarget::create(['id' => 10, 'app_id' => 1, 'access_token' => 'token']);

    expect(GithubAppInstallation::count())->toBe(101)
        ->and(GithubAppInstallation::find(101)->status)->toBe('suspended')
        ->and(GithubAppInstallation::find(1)->status)->toBe('active');
});

// ---------------------------------------------------------------------------
// Policies
// ---------------------------------------------------------------------------

it('lets only administrators manage apps', function (bool $isAdmin) {
    $user = User::factory()->create(['is_admin' => $isAdmin]);

    foreach (['viewAny' => GithubApp::class, 'create' => GithubApp::class, 'view' => $this->githubApp, 'update' => $this->githubApp, 'delete' => $this->githubApp] as $ability => $subject) {
        expect(Gate::forUser($user)->allows($ability, $subject))->toBe($isAdmin);
    }
})->with([true, false]);

it('lets the owner of the account, and no other user, manage an installation', function () {
    GithubTarget::create(['id' => 10, 'app_id' => 1, 'owner_id' => $this->user->id]);
    GithubTarget::create(['id' => 20, 'app_id' => 1]);
    $owned = GithubAppInstallation::create(['id' => 9, 'target_id' => 10]);
    $unowned = GithubAppInstallation::create(['id' => 8, 'target_id' => 20]);

    expect(Gate::forUser($this->user)->allows('update', $owned))->toBeTrue()
        ->and(Gate::forUser($this->user)->allows('update', $unowned))->toBeFalse()
        ->and(Gate::forUser(User::factory()->create())->allows('view', $owned))->toBeFalse();
});

it('lets the application redefine who manages apps', function () {
    Gate::define('manage-github-apps', fn (User $user): bool => $user->is($this->user));

    expect(Gate::forUser($this->user)->allows('update', $this->githubApp))->toBeTrue();
});
