<?php

/**
 * VerifyActionsOidcToken Action
 *
 * @description Verifies a GitHub Actions OIDC JWT (RS256) against GitHub's JWKS
 *              and returns its claims. Throws when the token is not trustworthy.
 */

namespace Modules\Klicksplit\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class VerifyActionsOidcToken
{
    /**
     * @return array<string, mixed> The verified claims.
     *
     * @throws InvalidArgumentException
     */
    public function handle(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Malformed token');
        }

        $header = json_decode($this->decode($parts[0]), true);
        $claims = json_decode($this->decode($parts[1]), true);
        if (! is_array($header) || ! is_array($claims) || ($header['alg'] ?? null) !== 'RS256' || empty($header['kid'])) {
            throw new InvalidArgumentException('Unsupported token');
        }

        $pem = $this->publicKey($header['kid']);
        $ok = openssl_verify($parts[0].'.'.$parts[1], $this->decode($parts[2]), $pem, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            throw new InvalidArgumentException('Bad signature');
        }

        $audience = (array) ($claims['aud'] ?? []);
        if (($claims['iss'] ?? null) !== config('klicksplit.oidc.issuer')
            || ! in_array(config('klicksplit.oidc.audience'), $audience, true)
            || ($claims['exp'] ?? 0) < time()
            || ($claims['nbf'] ?? 0) > time() + 60) {
            throw new InvalidArgumentException('Token claims rejected');
        }

        return $claims;
    }

    private function publicKey(string $kid): string
    {
        $keys = Cache::remember('klicksplit.jwks', 3600, fn () => Http::timeout(10)
            ->get(config('klicksplit.oidc.jwks_url'))
            ->throw()
            ->json('keys', []));

        foreach ($keys as $key) {
            if (($key['kid'] ?? null) === $kid && ($key['kty'] ?? null) === 'RSA') {
                return $this->pem($this->decode($key['n']), $this->decode($key['e']));
            }
        }

        // GitHub rotates keys: drop the cache so the next call refetches.
        Cache::forget('klicksplit.jwks');
        throw new InvalidArgumentException('Unknown signing key');
    }

    /** Wrap an RSA modulus and exponent in a PEM SubjectPublicKeyInfo. */
    private function pem(string $n, string $e): string
    {
        $int = fn (string $b) => "\x02".$this->len(strlen($b) + (ord($b[0]) > 127 ? 1 : 0)).(ord($b[0]) > 127 ? "\x00" : '').$b;
        $rsaKey = "\x30".$this->len(strlen($int($n).$int($e))).$int($n).$int($e);
        $bitString = "\x03".$this->len(strlen($rsaKey) + 1)."\x00".$rsaKey;
        $algorithm = hex2bin('300d06092a864886f70d0101010500');
        $der = "\x30".$this->len(strlen($algorithm.$bitString)).$algorithm.$bitString;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n").'-----END PUBLIC KEY-----';
    }

    private function len(int $n): string
    {
        if ($n < 128) {
            return chr($n);
        }
        $bytes = ltrim(pack('N', $n), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private function decode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
