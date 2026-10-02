<?php

namespace Modules\Kontext\Http\Controllers\OAuth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Kontext\Actions\OAuth\RegisterOAuthClient;
use Modules\Kontext\Exceptions\OAuthException;

/**
 * RFC 7591 dynamic client registration endpoint.
 */
class RegisterController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = 'kontext-oauth-register:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response()->json(['error' => 'slow_down', 'error_description' => 'Too many registrations.'], 429);
        }

        RateLimiter::hit($key, 3600);

        try {
            ['client' => $client, 'clientSecret' => $secret] = (new RegisterOAuthClient)->handle($request->json()->all());
        } catch (OAuthException $e) {
            return response()->json($e->toResponse(), $e->status);
        }

        return response()->json(array_filter([
            'client_id' => $client->client_id,
            'client_secret' => $secret,
            'client_id_issued_at' => $client->created_at->timestamp,
            'client_name' => $client->name,
            'redirect_uris' => $client->redirect_uris,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => $secret ? 'client_secret_post' : 'none',
        ], fn ($value) => $value !== null), 201, options: JSON_UNESCAPED_SLASHES);
    }
}
