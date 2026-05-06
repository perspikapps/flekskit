<?php

/**
 * BuildsGithubJwt Trait
 *
 * @description Provides a shared `buildJwt()` helper for any action or service
 *              that needs to authenticate with the GitHub App API using a
 *              short-lived RS256 JWT.
 *
 *              The JWT is valid for 9 minutes (GitHub's maximum is 10 minutes;
 *              the 1-minute safety margin accounts for clock skew).
 *
 *              See: https://docs.github.com/en/apps/creating-github-apps/authenticating-with-a-github-app/generating-a-json-web-token-jwt-for-a-github-app
 */

namespace Perspikapps\LaravelGithubApp\Concerns;

trait BuildsGithubJwt
{
    /**
     * Build a minimal GitHub App JWT for API authentication.
     *
     * @param  int  $appId  GitHub numeric App ID.
     * @param  string  $privateKey  PEM-encoded RSA private key.
     * @return string Signed JWT token (RFC 7519 base64url-encoded).
     *
     * @throws \RuntimeException If the private key is invalid or JWT signing fails.
     */
    protected function buildJwt(int $appId, string $privateKey): string
    {
        $now = time();

        // GitHub max JWT expiry is 10 minutes; use 9 minutes as a safety margin
        // for clock skew between our servers and GitHub's.
        $header = $this->base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = $this->base64url(json_encode([
            'iat' => $now - 60,   // issued 1 minute ago (allows for clock skew)
            'exp' => $now + 540,  // expires in 9 minutes (GitHub max: 10 minutes)
            'iss' => $appId,
        ]));

        $signingInput = $header.'.'.$payload;

        $privateKeyResource = openssl_pkey_get_private($privateKey);

        if (! $privateKeyResource) {
            throw new \RuntimeException(static::class.': invalid private key');
        }

        $signature = '';

        if (! openssl_sign($signingInput, $signature, $privateKeyResource, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException(static::class.': JWT signing failed');
        }

        return $signingInput.'.'.$this->base64url($signature);
    }

    /**
     * Encode data using base64url (URL-safe base64 without padding) as required by JWT RFC 7519.
     *
     * @param  string  $data  Raw bytes or JSON string to encode.
     * @return string base64url-encoded string.
     */
    private function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
