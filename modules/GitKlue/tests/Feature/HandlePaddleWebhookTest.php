<?php

/**
 * HandlePaddleWebhook tests
 *
 * @description Covers what a completed transaction unlocks, and that a replayed
 *              webhook changes nothing.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Actions\HandlePaddleWebhook;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;
use Modules\GitKlue\Models\Purchase;
use Modules\GitKlue\Models\Repo;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Build a Paddle notification body.
 *
 * @param  array<string, mixed>  $custom
 * @return array<string, mixed>
 */
function paddleEvent(array $custom, string $transactionId = 'txn_01', string $event = 'transaction.completed'): array
{
    return [
        'event_type' => $event,
        'data' => [
            'id' => $transactionId,
            'status' => 'completed',
            'currency_code' => 'EUR',
            'details' => ['totals' => ['total' => 200]],
            'custom_data' => $custom,
        ],
    ];
}

it('marks the purchased repository paid', function () {
    $user = User::factory()->create();
    $repo = Repo::factory()->for($user)->create();

    $purchase = app(HandlePaddleWebhook::class)->handle(
        paddleEvent(['user_id' => (string) $user->getKey(), 'product' => 'extra_repo', 'repo_id' => (string) $repo->getKey()])
    );

    expect($repo->fresh()->paid)->toBeTrue()
        ->and($purchase->repo_id)->toBe($repo->getKey())
        ->and($purchase->amount_cents)->toBe(200);
});

it('grants a lifetime tier', function () {
    $user = User::factory()->create();

    app(HandlePaddleWebhook::class)->handle(
        paddleEvent(['user_id' => (string) $user->getKey(), 'product' => 'pro'], 'txn_pro')
    );

    expect(Entitlement::where('user_id', $user->getKey())->first()->tier)->toBe(Tier::Pro);
});

it('is inert on a redelivered webhook', function () {
    $user = User::factory()->create();
    $repo = Repo::factory()->for($user)->create();
    $payload = paddleEvent(['user_id' => (string) $user->getKey(), 'product' => 'extra_repo', 'repo_id' => (string) $repo->getKey()]);

    app(HandlePaddleWebhook::class)->handle($payload);
    app(HandlePaddleWebhook::class)->handle($payload);

    expect(Purchase::count())->toBe(1);
});

it('ignores events that are not a completed payment', function () {
    $user = User::factory()->create();

    $purchase = app(HandlePaddleWebhook::class)->handle(
        paddleEvent(['user_id' => (string) $user->getKey(), 'product' => 'pro'], 'txn_x', 'transaction.created')
    );

    expect($purchase)->toBeNull()
        ->and(Purchase::count())->toBe(0);
});

it('ignores a payload with no custom data to act on', function () {
    expect(app(HandlePaddleWebhook::class)->handle(paddleEvent([])))->toBeNull();
});

it('refuses to unlock a repository belonging to another user', function () {
    $buyer = User::factory()->create();
    $otherRepo = Repo::factory()->for(User::factory()->create())->create();

    $purchase = app(HandlePaddleWebhook::class)->handle(
        paddleEvent(['user_id' => (string) $buyer->getKey(), 'product' => 'extra_repo', 'repo_id' => (string) $otherRepo->getKey()])
    );

    expect($otherRepo->fresh()->paid)->toBeFalse()
        ->and($purchase->repo_id)->toBeNull();
});
