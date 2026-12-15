<?php

/**
 * Paddle webhook endpoint tests
 *
 * @description The endpoint is public, so its only guard is the signature.
 */

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config()->set('gitklue.paddle.webhook_secret', 'pdl_ntfset_secret');
});

it('rejects an unsigned notification', function () {
    $this->postJson(route('api.gitklue.paddle.webhook'), ['event_type' => 'transaction.completed'])
        ->assertStatus(400);
});

it('grants the tier on a correctly signed notification', function () {
    $user = User::factory()->create();

    $payload = json_encode([
        'event_type' => 'transaction.completed',
        'data' => [
            'id' => 'txn_signed',
            'status' => 'completed',
            'currency_code' => 'EUR',
            'details' => ['totals' => ['total' => 1000]],
            'custom_data' => ['user_id' => (string) $user->getKey(), 'product' => 'hobby'],
        ],
    ], JSON_THROW_ON_ERROR);

    $timestamp = time();

    $this->call(
        'POST',
        route('api.gitklue.paddle.webhook'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_PADDLE_SIGNATURE' => "ts={$timestamp};h1=".hash_hmac('sha256', $timestamp.':'.$payload, 'pdl_ntfset_secret'),
        ],
        $payload,
    )->assertOk()->assertJson(['handled' => true]);

    expect(Entitlement::where('user_id', $user->getKey())->first()->tier)->toBe(Tier::Hobby);
});
