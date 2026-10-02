<?php

namespace Modules\Kontext\Http\Controllers\OAuth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Kontext\Actions\OAuth\IssueAuthorizationCode;
use Modules\Kontext\Actions\OAuth\ResolveServerFromResource;
use Modules\Kontext\Exceptions\OAuthException;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\OAuthClient;

/**
 * OAuth authorization endpoint: shows the consent screen to the signed-in
 * user and redirects back to the client with a code (or an error).
 *
 * Problems with the client or redirect URI are shown on-page and never
 * redirected, so an attacker cannot use Kontext as an open redirector.
 */
class AuthorizeController extends Controller
{
    public function show(Request $request): View
    {
        [$client, $server, $error] = $this->resolve($request);

        return view('kontext::oauth.authorize', [
            'client' => $client,
            'server' => $server,
            'error' => $error,
            'params' => $request->only(['client_id', 'redirect_uri', 'state', 'code_challenge', 'code_challenge_method', 'resource', 'scope']),
        ]);
    }

    public function decide(Request $request): RedirectResponse|View
    {
        [$client, $server, $error] = $this->resolve($request);

        if ($error !== null) {
            return $this->show($request);
        }

        $redirectUri = (string) $request->input('redirect_uri');
        $state = $request->input('state');

        if ($request->input('decision') !== 'approve') {
            return $this->redirectWith($redirectUri, ['error' => 'access_denied', 'state' => $state]);
        }

        try {
            $code = (new IssueAuthorizationCode)->handle(
                $client,
                $request->user(),
                $server,
                $redirectUri,
                (string) $request->input('code_challenge'),
                (string) $request->input('code_challenge_method', 'S256'),
                $request->input('scope'),
            );
        } catch (OAuthException $e) {
            return $this->redirectWith($redirectUri, ['error' => $e->error, 'error_description' => $e->getMessage(), 'state' => $state]);
        }

        return $this->redirectWith($redirectUri, ['code' => $code, 'state' => $state, 'iss' => url('/')]);
    }

    /**
     * @return array{0: OAuthClient|null, 1: McpServer|null, 2: string|null}
     */
    protected function resolve(Request $request): array
    {
        $client = OAuthClient::where('client_id', (string) $request->input('client_id'))->first();

        if (! $client || $client->isRevoked()) {
            return [null, null, 'Unknown OAuth client.'];
        }

        if (! $client->allowsRedirect((string) $request->input('redirect_uri'))) {
            return [$client, null, 'The redirect URI is not registered for this client.'];
        }

        if ($request->input('response_type', 'code') !== 'code') {
            return [$client, null, 'Only the authorization code flow is supported.'];
        }

        try {
            $server = (new ResolveServerFromResource)->handle($request->input('resource'));
        } catch (OAuthException $e) {
            return [$client, null, $e->getMessage()];
        }

        return [$client, $server, null];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    protected function redirectWith(string $uri, array $params): RedirectResponse
    {
        $separator = str_contains($uri, '?') ? '&' : '?';

        return redirect()->away($uri.$separator.http_build_query(array_filter($params, fn ($value) => $value !== null)));
    }
}
