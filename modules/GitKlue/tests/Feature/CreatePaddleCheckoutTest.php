<?php

/**
 * CreatePaddleCheckout tests
 *
 * @description Pins that prices are resolved from the buyer's tier, never from
 *              the request.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\GitKlue\Actions\CreatePaddleCheckout;
use Modules\GitKlue\Models\Entitlement;
use Modules\GitKlue\Models\Repo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('gitklue.paddle.api_key', 'pdl_test_key');
    config()->set('gitklue.paddle.prices', [
        'extra_repo' => 'pri_extra',
        'extra_repo_hobby' => 'pri_extra_hobby',
        'hobby' => 'pri_hobby',
        'pro' => 'pri_pro',
        'hobby_to_pro' => 'pri_hobby_to_pro',
    ]);

    Http::fake([
        'api.paddle.com/transactions' => Http::response([
            'data' => ['id' => 'txn_created', 'checkout' => ['url' => 'https://pay.paddle.io/txn_created']],
        ]),
        '*' => Http::response([], 200),
    ]);
});

it('charges the full extra-repo price on the free tier', function () {
    $user = User::factory()->create();
    $repo = Repo::factory()->for($user)->create();

    $checkout = app(CreatePaddleCheckout::class)->handle($user, 'extra_repo', $repo);

    expect($checkout['price_id'])->toBe('pri_extra')
        ->and($checkout['amount_cents'])->toBe(200)
        ->and($checkout['checkout_url'])->toBe('https://pay.paddle.io/txn_created');
});

it('charges the discounted extra-repo price on hobby', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->hobby()->create();
    $repo = Repo::factory()->for($user)->create();

    $checkout = app(CreatePaddleCheckout::class)->handle($user, 'extra_repo', $repo);

    expect($checkout['price_id'])->toBe('pri_extra_hobby')
        ->and($checkout['amount_cents'])->toBe(100);
});

it('refuses to sell an extra repository to pro', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();
    $repo = Repo::factory()->for($user)->create();

    expect(fn () => app(CreatePaddleCheckout::class)->handle($user, 'extra_repo', $repo))
        ->toThrow(InvalidArgumentException::class);
});

it('charges only the difference when upgrading hobby to pro', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->hobby()->create();

    $checkout = app(CreatePaddleCheckout::class)->handle($user, 'pro');

    expect($checkout['price_id'])->toBe('pri_hobby_to_pro')
        ->and($checkout['amount_cents'])->toBe(1000);
});

it('charges the full price when buying pro directly', function () {
    $checkout = app(CreatePaddleCheckout::class)->handle(User::factory()->create(), 'pro');

    expect($checkout['price_id'])->toBe('pri_pro')
        ->and($checkout['amount_cents'])->toBe(2000);
});

it('refuses to sell a tier the buyer already holds', function () {
    $user = User::factory()->create();
    Entitlement::factory()->for($user)->pro()->create();

    expect(fn () => app(CreatePaddleCheckout::class)->handle($user, 'pro'))
        ->toThrow(InvalidArgumentException::class);
});

it('refuses an unknown product', function () {
    expect(fn () => app(CreatePaddleCheckout::class)->handle(User::factory()->create(), 'lifetime-everything'))
        ->toThrow(InvalidArgumentException::class);
});

it('requires the repository an extra-repo purchase unlocks', function () {
    expect(fn () => app(CreatePaddleCheckout::class)->handle(User::factory()->create(), 'extra_repo'))
        ->toThrow(InvalidArgumentException::class);
});

it('sends the buyer and product to paddle as custom data', function () {
    $user = User::factory()->create();
    $repo = Repo::factory()->for($user)->create();

    app(CreatePaddleCheckout::class)->handle($user, 'extra_repo', $repo);

    Http::assertSent(fn ($request) => $request['custom_data']['user_id'] === (string) $user->getKey()
        && $request['custom_data']['product'] === 'extra_repo'
        && $request['custom_data']['repo_id'] === (string) $repo->getKey());
});
