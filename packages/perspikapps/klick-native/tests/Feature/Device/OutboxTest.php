<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Perspikapps\KlickNative\Actions\DiscardDeadOutboxItem;
use Perspikapps\KlickNative\Actions\EnqueueOutboxItem;
use Perspikapps\KlickNative\Actions\FlushOutbox;
use Perspikapps\KlickNative\Actions\PruneSentOutboxItems;
use Perspikapps\KlickNative\Actions\ResetStuckOutboxItems;
use Perspikapps\KlickNative\Actions\RetryDeadOutboxItem;
use Perspikapps\KlickNative\Actions\StoreDeviceCredentials;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;
use Perspikapps\KlickNative\Testing\InteractsWithMobileSurface;
use Tests\TestCase;

uses(TestCase::class, InteractsWithMobileSurface::class);

beforeEach(function () {
    $this->capabilities = $this->bootMobileSurface();
    config()->set('klick-native.api.base_url', 'https://fleet.test');
    app(StoreDeviceCredentials::class)->handle([
        'access_token' => '1|access', 'refresh_token' => str_repeat('r', 64), 'device_secret' => 'device-secret',
        'access_expires_at' => now()->addDay()->toIso8601String(), 'team_id' => 3, 'abilities' => ['native:test'],
    ]);
    $this->enqueue = app(EnqueueOutboxItem::class);
});

afterEach(fn () => $this->restoreServerSurface());

it('queues a write with an idempotency key', function () {
    $item = $this->enqueue->handle('trip.1', 'post', '/telematik/trips', ['a' => 1]);

    expect($item->status)->toBe(OutboxStatus::Pending)
        ->and($item->method)->toBe('POST')
        ->and($item->idempotency_key)->toHaveLength(26)
        ->and($item->bytes)->toBe(7);
});

it('evicts the oldest droppable items when full and never drops critical ones', function () {
    config()->set('klick-native.outbox.max_items', 2);
    $old = $this->enqueue->handle('positions', 'POST', '/p', ['n' => 1], droppable: true);
    $this->enqueue->handle('trip', 'POST', '/t', ['n' => 2]);

    $critical = $this->enqueue->handle('sos', 'POST', '/sos', ['n' => 3], priority: 9);
    $refused = $this->enqueue->handle('positions', 'POST', '/p', ['n' => 4], droppable: true);

    expect(OutboxItem::find($old->id))->toBeNull()
        ->and($critical)->not->toBeNull()
        ->and($refused)->toBeNull();
});

it('delivers items in stream order, priority first, signed and idempotent', function () {
    Http::fake(['fleet.test/*' => Http::response(['ok' => true], 201)]);
    $a1 = $this->enqueue->handle('trip.a', 'POST', '/trips', ['step' => 'a1']);
    $b1 = $this->enqueue->handle('trip.b', 'POST', '/trips', ['step' => 'b1']);
    $a2 = $this->enqueue->handle('trip.a', 'POST', '/trips', ['step' => 'a2']);
    $sos = $this->enqueue->handle('sos', 'POST', '/sos', ['step' => 'sos'], priority: 9);

    $report = app(FlushOutbox::class)->handle();

    expect($report->sent)->toBe(4);
    $order = collect(Http::recorded())->map(fn ($pair) => $pair[0]->data()['step'])->all();
    expect($order[0])->toBe('sos')
        ->and(array_search('a1', $order))->toBeLessThan(array_search('a2', $order));

    Http::assertSent(fn (Request $request) => $request->hasHeader('Idempotency-Key', $a1->idempotency_key)
        && $request->hasHeader('X-KN-Signature')
        && $request->hasHeader('Authorization', 'Bearer 1|access'));
    expect(OutboxItem::query()->where('status', OutboxStatus::Sent)->count())->toBe(4);
});

it('backs off a retryable failure and holds the rest of its stream', function () {
    Http::fake(['fleet.test/*' => Http::response(['error' => ['code' => 'boom']], 503)]);
    $first = $this->enqueue->handle('trip.a', 'POST', '/trips', ['n' => 1]);
    $second = $this->enqueue->handle('trip.a', 'POST', '/trips', ['n' => 2]);

    $report = app(FlushOutbox::class)->handle();

    expect($report->retried)->toBe(1)
        ->and($first->fresh()->status)->toBe(OutboxStatus::Pending)
        ->and($first->fresh()->attempts)->toBe(1)
        ->and($first->fresh()->next_attempt_at->isFuture())->toBeTrue()
        ->and($second->fresh()->attempts)->toBe(0);
    Http::assertSentCount(1);
});

it('honours Retry-After on 429', function () {
    Http::fake(['fleet.test/*' => Http::response([], 429, ['Retry-After' => '120'])]);
    $item = $this->enqueue->handle('trip', 'POST', '/trips');

    app(FlushOutbox::class)->handle();

    expect($item->fresh()->next_attempt_at->diffInSeconds(now(), true))->toBeGreaterThan(110);
});

it('marks permanent failures dead so the user can retry or discard them', function () {
    Http::fake(['fleet.test/*' => Http::response(['error' => ['code' => 'validation_failed', 'message' => 'Bad data']], 422)]);
    $item = $this->enqueue->handle('trip', 'POST', '/trips');

    app(FlushOutbox::class)->handle();
    expect($item->fresh()->status)->toBe(OutboxStatus::Dead)->and($item->fresh()->last_error)->toBe('Bad data');

    app(RetryDeadOutboxItem::class)->handle($item->fresh());
    expect($item->fresh()->status)->toBe(OutboxStatus::Pending)->and($item->fresh()->attempts)->toBe(0);

    $item->fresh()->forceFill(['status' => OutboxStatus::Dead])->save();
    expect(app(DiscardDeadOutboxItem::class)->handle($item->fresh()))->toBeTrue()->and(OutboxItem::find($item->id))->toBeNull();
});

it('dead-letters unexpected failures after the attempt limit', function () {
    config()->set('klick-native.outbox.max_attempts', 2);
    Http::fake(fn () => throw new RuntimeException('Malformed payload'));
    $item = $this->enqueue->handle('trip', 'POST', '/trips');

    app(FlushOutbox::class)->handle();
    expect($item->fresh()->status)->toBe(OutboxStatus::Pending);

    $item->fresh()->forceFill(['next_attempt_at' => null])->save();
    app(FlushOutbox::class)->handle();

    expect($item->fresh()->status)->toBe(OutboxStatus::Dead)
        ->and($item->fresh()->last_error)->toBe('Malformed payload');
});

it('keeps everything when offline', function () {
    $this->capabilities->connectivity()->goOffline();
    $item = $this->enqueue->handle('trip', 'POST', '/trips');
    Http::fake();

    $report = app(FlushOutbox::class)->handle();

    expect($report->offline)->toBeTrue()->and($item->fresh()->status)->toBe(OutboxStatus::Pending);
    Http::assertNothingSent();
});

it('wipes the device and stops when the server revoked it', function () {
    Http::fake(['fleet.test/*' => Http::response(['error' => ['code' => 'device_revoked']], 401)]);
    $this->enqueue->handle('trip', 'POST', '/trips');

    $report = app(FlushOutbox::class)->handle();

    expect($report->revoked)->toBeTrue()
        ->and(OutboxItem::count())->toBe(0)
        ->and($this->capabilities->secureStore()->get('klick-native.access_token'))->toBeNull();
});

it('refreshes an expired access token once and retries', function () {
    Http::fakeSequence('fleet.test/api/v1/trips')
        ->push(['message' => 'Unauthenticated.'], 401)
        ->push(['ok' => true], 201);
    Http::fake(['fleet.test/api/v1/native/devices/refresh' => Http::response(['access_token' => '2|new', 'refresh_token' => str_repeat('n', 64)], 200)]);
    $item = $this->enqueue->handle('trip', 'POST', '/trips');

    app(FlushOutbox::class)->handle();

    expect($item->fresh()->status)->toBe(OutboxStatus::Sent)
        ->and($this->capabilities->secureStore()->get('klick-native.access_token'))->toBe('2|new');
});

it('recovers items stuck while sending and prunes old sent items', function () {
    $stuck = $this->enqueue->handle('trip', 'POST', '/trips');
    $stuck->forceFill(['status' => OutboxStatus::Sending, 'sending_since' => now()->subMinutes(5)])->save();
    $sent = $this->enqueue->handle('trip', 'POST', '/trips');
    $sent->forceFill(['status' => OutboxStatus::Sent, 'sent_at' => now()->subDays(2)])->save();

    expect(app(ResetStuckOutboxItems::class)->handle())->toBe(1)
        ->and($stuck->fresh()->status)->toBe(OutboxStatus::Pending)
        ->and(app(PruneSentOutboxItems::class)->handle())->toBe(1);
});

it('computes a bounded exponential backoff', function (int $attempts, int $min, int $max) {
    $delay = app(FlushOutbox::class)->backoff($attempts);

    expect($delay)->toBeGreaterThanOrEqual($min)->toBeLessThanOrEqual($max);
})->with([
    [1, 4, 6],
    [3, 16, 24],
    [20, 720, 1080],
]);
