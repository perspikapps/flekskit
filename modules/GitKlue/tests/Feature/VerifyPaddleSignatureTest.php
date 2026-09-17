<?php

/**
 * VerifyPaddleSignature tests
 */

use Modules\GitKlue\Actions\VerifyPaddleSignature;
use Modules\GitKlue\Exceptions\InvalidPaddleSignature;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('gitklue.paddle.webhook_secret', 'pdl_ntfset_secret');
    config()->set('gitklue.paddle.signature_tolerance', 5);

    $this->sign = function (string $payload, ?int $timestamp = null): string {
        $timestamp ??= time();

        return "ts={$timestamp};h1=".hash_hmac('sha256', $timestamp.':'.$payload, 'pdl_ntfset_secret');
    };
});

it('accepts a correctly signed payload', function () {
    $payload = '{"event_type":"transaction.completed"}';

    expect(app(VerifyPaddleSignature::class)->handle(($this->sign)($payload), $payload))->toBeTrue();
});

it('rejects a tampered payload', function () {
    $signature = ($this->sign)('{"event_type":"transaction.completed"}');

    expect(fn () => app(VerifyPaddleSignature::class)->handle($signature, '{"event_type":"transaction.refunded"}'))
        ->toThrow(InvalidPaddleSignature::class);
});

it('rejects a replayed signature outside the tolerance window', function () {
    $payload = '{"event_type":"transaction.completed"}';
    $signature = ($this->sign)($payload, time() - 3600);

    expect(fn () => app(VerifyPaddleSignature::class)->handle($signature, $payload))
        ->toThrow(InvalidPaddleSignature::class);
});

it('rejects a malformed header', function () {
    expect(fn () => app(VerifyPaddleSignature::class)->handle('nonsense', '{}'))
        ->toThrow(InvalidPaddleSignature::class);
});

it('refuses to verify when no secret is configured', function () {
    config()->set('gitklue.paddle.webhook_secret', null);

    expect(fn () => app(VerifyPaddleSignature::class)->handle('ts=1;h1=abc', '{}'))
        ->toThrow(InvalidPaddleSignature::class);
});
