<?php

/**
 * VerifyPaddleSignature Action
 *
 * @description Verifies the `Paddle-Signature` header on an inbound webhook.
 *              Paddle signs `{timestamp}:{raw body}` with HMAC-SHA256 using the
 *              notification secret. Comparison is constant-time and replays
 *              outside the tolerance window are rejected.
 */

namespace Modules\GitKlue\Actions;

use Modules\GitKlue\Exceptions\InvalidPaddleSignature;

class VerifyPaddleSignature
{
    /**
     * Verify a webhook signature, throwing when it does not hold.
     *
     * @param  string  $header  Raw `Paddle-Signature` header value
     * @param  string  $payload  Raw, unparsed request body
     *
     * @throws InvalidPaddleSignature
     */
    public function handle(string $header, string $payload): bool
    {
        $secret = (string) config('gitklue.paddle.webhook_secret');

        if ($secret === '') {
            throw InvalidPaddleSignature::because('no notification secret is configured');
        }

        $parts = $this->parse($header);

        if (! isset($parts['ts'], $parts['h1'])) {
            throw InvalidPaddleSignature::because('the signature header is malformed');
        }

        $tolerance = (int) config('gitklue.paddle.signature_tolerance', 5) * 60;

        if (abs(time() - (int) $parts['ts']) > $tolerance) {
            throw InvalidPaddleSignature::because('the signature timestamp is outside the tolerance window');
        }

        $expected = hash_hmac('sha256', $parts['ts'].':'.$payload, $secret);

        if (! hash_equals($expected, $parts['h1'])) {
            throw InvalidPaddleSignature::because('the signature does not match the payload');
        }

        return true;
    }

    /**
     * Split `ts=...;h1=...` into its key/value pairs.
     *
     * @return array<string, string>
     */
    private function parse(string $header): array
    {
        $parts = [];

        foreach (explode(';', $header) as $segment) {
            if (! str_contains($segment, '=')) {
                continue;
            }

            [$key, $value] = explode('=', trim($segment), 2);
            $parts[trim($key)] = trim($value);
        }

        return $parts;
    }
}
