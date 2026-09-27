<?php

namespace Modules\Kontext\Http\Controllers\OAuth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Kontext\Actions\OAuth\AuthenticateOAuthClient;
use Modules\Kontext\Actions\OAuth\RevokeOAuthToken;
use Modules\Kontext\Exceptions\OAuthException;

/**
 * RFC 7009 token revocation endpoint.
 */
class RevokeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $client = (new AuthenticateOAuthClient)->handle($request->input('client_id'), $request->input('client_secret'));
        } catch (OAuthException $e) {
            return response()->json($e->toResponse(), $e->status);
        }

        (new RevokeOAuthToken)->handle($client, (string) $request->input('token'));

        return response()->json([], 200);
    }
}
