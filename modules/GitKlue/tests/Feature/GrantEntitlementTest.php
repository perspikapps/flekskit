<?php

/**
 * GrantEntitlement tests
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Actions\GrantEntitlement;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('grants a tier to a user', function () {
    $user = User::factory()->create();

    $entitlement = app(GrantEntitlement::class)->handle($user, Tier::Hobby, 'txn_1');

    expect($entitlement->tier)->toBe(Tier::Hobby)
        ->and($entitlement->paddle_transaction_id)->toBe('txn_1')
        ->and($entitlement->granted_at)->not->toBeNull();
});

it('upgrades hobby to pro', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->hobby()->create();

    expect(app(GrantEntitlement::class)->handle($user, Tier::Pro, 'txn_2')->tier)->toBe(Tier::Pro);
});

it('never demotes a higher tier', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();

    expect(app(GrantEntitlement::class)->handle($user, Tier::Hobby, 'txn_3')->tier)->toBe(Tier::Pro);
});

it('keeps one entitlement row per user', function () {
    $user = User::factory()->create();

    app(GrantEntitlement::class)->handle($user, Tier::Hobby, 'txn_4');
    app(GrantEntitlement::class)->handle($user, Tier::Pro, 'txn_5');

    expect(Entitlement::where('user_id', $user->getKey())->count())->toBe(1);
});
