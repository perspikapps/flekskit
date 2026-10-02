<?php

namespace Modules\Kontext\Actions\OAuth;

use Illuminate\Support\Str;
use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\OAuthClient;

/**
 * RFC 7591 dynamic client registration.
 *
 * Redirect URIs must be https, http on a loopback host (native apps, RFC 8252)
 * or a private-use URI scheme (e.g. `cursor://`). Clients registering with
 * `token_endpoint_auth_method=client_secret_post` receive a secret once.
 */
class RegisterOAuthClient
{
    protected const FORBIDDEN_SCHEMES = ['javascript', 'data', 'file', 'vbscript', 'blob'];

    /**
     * @param  array<string, mixed>  $metadata
     * @return array{client: OAuthClient, clientSecret: string|null}
     */
    public function handle(array $metadata): array
    {
        $redirectUris = $metadata['redirect_uris'] ?? null;

        if (! is_array($redirectUris) || $redirectUris === []) {
            throw new OAuthException('invalid_redirect_uri', 'At least one redirect_uri is required.');
        }

        foreach ($redirectUris as $uri) {
            if (! is_string($uri) || ! $this->isAllowedRedirect($uri)) {
                throw new OAuthException('invalid_redirect_uri', 'Redirect URI is not allowed: '.(is_string($uri) ? $uri : gettype($uri)));
            }
        }

        $authMethod = $metadata['token_endpoint_auth_method'] ?? 'none';

        if (! in_array($authMethod, ['none', 'client_secret_post'], true)) {
            throw new OAuthException('invalid_client_metadata', 'Unsupported token_endpoint_auth_method.');
        }

        $secret = $authMethod === 'client_secret_post' ? Str::random(48) : null;

        $client = OAuthClient::create([
            'client_id' => (string) Str::uuid(),
            'name' => Str::limit((string) ($metadata['client_name'] ?? 'MCP client'), 120, ''),
            'redirect_uris' => array_values($redirectUris),
            'secret_hash' => $secret ? hash('sha256', $secret) : null,
        ]);

        return ['client' => $client, 'clientSecret' => $secret];
    }

    protected function isAllowedRedirect(string $uri): bool
    {
        $parts = parse_url($uri);
        $scheme = strtolower($parts['scheme'] ?? '');

        if ($scheme === '' || isset($parts['fragment']) || in_array($scheme, self::FORBIDDEN_SCHEMES, true)) {
            return false;
        }

        if ($scheme === 'https') {
            return isset($parts['host']);
        }

        if ($scheme === 'http') {
            return in_array(strtolower(trim($parts['host'] ?? '', '[]')), ['localhost', '127.0.0.1', '::1'], true);
        }

        // Private-use scheme for native apps (RFC 8252 §7.1).
        return true;
    }
}
