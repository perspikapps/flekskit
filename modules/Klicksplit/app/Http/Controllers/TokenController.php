<?php

namespace Modules\Klicksplit\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Modules\Klicksplit\Actions\MintInstallationToken;
use Modules\Klicksplit\Actions\VerifyActionsOidcToken;

class TokenController
{
    public function __invoke(Request $request, VerifyActionsOidcToken $verify, MintInstallationToken $mint): JsonResponse
    {
        $data = $request->validate([
            'owner' => ['required', 'string', 'regex:/^[A-Za-z0-9-]+$/'],
            'repositories' => ['array'],
            'repositories.*' => ['string', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);

        try {
            $claims = $verify->handle((string) $request->bearerToken());
        } catch (InvalidArgumentException) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (! in_array($claims['repository_owner'] ?? null, config('klicksplit.allowed_callers'), true)
            || ! in_array($data['owner'], config('klicksplit.allowed_targets'), true)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json($mint->handle($data['owner'], $data['repositories'] ?? []));
    }
}
