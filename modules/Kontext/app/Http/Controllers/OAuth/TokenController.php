<?php

namespace Modules\Kontext\Http\Controllers\OAuth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Kontext\Actions\OAuth\AuthenticateOAuthClient;
use Modules\Kontext\Actions\OAuth\ExchangeAuthorizationCode;
use Modules\Kontext\Actions\OAuth\RefreshAccessToken;
use Modules\Kontext\Exceptions\OAuthException;

/**
 * OAuth token endpoint (`authorization_code` + PKCE and `refresh_token` grants).
 */
class TokenController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $client = (new AuthenticateOAuthClient)->handle($request->input('client_id'), $request->input('client_secret'));

            $tokens = match ($request->input('grant_type')) {
                'authorization_code' => (new ExchangeAuthorizationCode)->handle(
                    $client,
                    (string) $request->input('code'),
                    (string) $request->input('code_verifier'),
                    (string) $request->input('redirect_uri'),
                    $request->input('resource'),
                ),
                'refresh_token' => (new RefreshAccessToken)->handle($client, (string) $request->input('refresh_token')),
                default => throw new OAuthException('unsupported_grant_type', 'Unsupported grant_type.'),
            };
        } catch (OAuthException $e) {
            return response()->json($e->toResponse(), $e->status, ['Cache-Control' => 'no-store']);
        }

        return response()->json($tokens, 200, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }
}
