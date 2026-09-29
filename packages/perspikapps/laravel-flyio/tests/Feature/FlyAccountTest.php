<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelFlyio\Actions\CheckFlyAccount;
use Perspikapps\LaravelFlyio\Actions\DeleteFlyAccount;
use Perspikapps\LaravelFlyio\Actions\SaveFlyAccount;
use Perspikapps\LaravelFlyio\Builds\BuildKitBuilder;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Facades\Flyio;
use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('encrypts and hides the API token', function () {
    $account = FlyAccount::factory()->create(['api_token' => 'FlyV1 secret']);

    expect(DB::table('flyio_accounts')->value('api_token'))->not->toContain('secret')
        ->and($account->fresh()->api_token)->toBe('FlyV1 secret')
        ->and($account->toArray())->not->toHaveKey('api_token')
        ->and($account->client()->credentials()->authorizationHeader())->toBe('FlyV1 secret');
});

it('scopes accounts by owner', function () {
    $team = Team::factory()->create();
    $platform = FlyAccount::factory()->create();
    $mine = FlyAccount::factory()->ownedBy($team)->create();
    FlyAccount::factory()->ownedBy(Team::factory()->create())->create();

    expect(FlyAccount::platform()->pluck('id')->all())->toBe([$platform->id])
        ->and(FlyAccount::ownedBy($team)->pluck('id')->all())->toBe([$mine->id])
        ->and(FlyAccount::availableTo($team)->pluck('id')->sort()->values()->all())->toBe([$platform->id, $mine->id])
        ->and($mine->isOwnedBy($team))->toBeTrue()
        ->and($platform->isPlatform())->toBeTrue();
});

it('saves accounts keeping the token when left blank and never changing the owner', function () {
    $team = Team::factory()->create();

    $account = (new SaveFlyAccount)->handle(['name' => 'Acme', 'org_slug' => 'acme', 'api_token' => 'tok', 'network' => ''], $team);
    (new SaveFlyAccount)->handle(['name' => 'Acme 2', 'api_token' => '', 'owner_id' => 999], account: $account);

    expect($account->fresh())
        ->name->toBe('Acme 2')
        ->api_token->toBe('tok')
        ->network->toBeNull()
        ->owner_id->toBe($team->id);
});

it('records connection checks', function () {
    $account = FlyAccount::factory()->create();
    Http::fake(['api.machines.dev/*' => Http::sequence()->push(['apps' => []])->push(['error' => 'nope'], 401)]);

    expect((new CheckFlyAccount)->handle($account))->toBeTrue()
        ->and($account->fresh()->last_error)->toBeNull()
        ->and((new CheckFlyAccount)->handle($account))->toBeFalse()
        ->and($account->fresh()->last_error)->not->toBeNull()
        ->and($account->fresh()->last_checked_at)->not->toBeNull();
});

it('lets applications veto the deletion of accounts in use', function () {
    $account = FlyAccount::factory()->create(['name' => 'Busy']);
    FlyAccount::deleting(fn (FlyAccount $deleting) => $deleting->name === 'Busy' ? false : null);

    expect(fn () => (new DeleteFlyAccount)->handle($account))->toThrow(FlyException::class, 'still in use');

    $account->update(['name' => 'Idle']);
    (new DeleteFlyAccount)->handle($account);
    expect(FlyAccount::find($account->id))->toBeNull();
});

it('authorizes global admins and the owning team owner only', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['user_id' => $owner->id]);
    $account = FlyAccount::factory()->ownedBy($team)->create();
    $platform = FlyAccount::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $stranger = User::factory()->create();

    expect(Gate::forUser($owner)->allows('update', $account))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('manageFor', [FlyAccount::class, $team]))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $platform))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('viewAny', FlyAccount::class))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('update', $account))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('manageFor', [FlyAccount::class, $team]))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $platform))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('viewAny', FlyAccount::class))->toBeTrue();
});

it('exposes clients and builders through the facade', function () {
    $account = FlyAccount::factory()->create(['region' => 'ams']);

    expect(Flyio::forAccount($account)->org())->toBe('kontext-test')
        ->and(Flyio::client('tok', 'acme')->org())->toBe('acme')
        ->and(Flyio::builder($account, 'app'))->toBeInstanceOf(BuildKitBuilder::class);
});
