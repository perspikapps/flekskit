<?php

namespace Perspikapps\KlickNative\Support;

/**
 * Canonical request signature shared by the device client and the server.
 *
 *   METHOD \n PATH[?sorted query] \n TIMESTAMP \n NONCE \n hex(sha256(body))
 *
 * signed with HMAC-SHA256 using the per-device secret, sent as
 * "X-KN-Signature: v1=<base64>".
 */
final class RequestSignature
{
    public const VERSION = 'v1';

    public static function canonical(string $method, string $path, string $query, int|string $timestamp, string $nonce, string $body): string
    {
        return implode("\n", [
            strtoupper($method),
            '/'.ltrim($path, '/').self::sortedQuery($query),
            (string) $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);
    }

    public static function sign(string $secret, string $canonical): string
    {
        return self::VERSION.'='.base64_encode(hash_hmac('sha256', $canonical, $secret, true));
    }

    public static function verify(string $secret, string $canonical, string $signature): bool
    {
        return hash_equals(self::sign($secret, $canonical), $signature);
    }

    protected static function sortedQuery(string $query): string
    {
        if ($query === '') {
            return '';
        }

        $parts = explode('&', $query);
        sort($parts, SORT_STRING);

        return '?'.implode('&', $parts);
    }
}
