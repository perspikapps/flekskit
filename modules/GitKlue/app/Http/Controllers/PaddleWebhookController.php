<?php

/**
 * PaddleWebhookController
 *
 * @description Public Paddle notification endpoint. Verifies the HMAC signature
 *              against the raw request body before anything is parsed, then
 *              hands the payload to the Action that grants entitlements.
 */

namespace Modules\GitKlue\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\GitKlue\Actions\HandlePaddleWebhook;
use Modules\GitKlue\Actions\VerifyPaddleSignature;
use Modules\GitKlue\Exceptions\InvalidPaddleSignature;

class PaddleWebhookController extends Controller
{
    /**
     * Accept a Paddle notification.
     */
    public function __invoke(
        Request $request,
        VerifyPaddleSignature $verifyPaddleSignature,
        HandlePaddleWebhook $handlePaddleWebhook,
    ): JsonResponse {
        try {
            $verifyPaddleSignature->handle((string) $request->header('Paddle-Signature'), $request->getContent());
        } catch (InvalidPaddleSignature $exception) {
            Log::warning($exception->getMessage());

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $purchase = $handlePaddleWebhook->handle((array) $request->json()->all());

        return response()->json(['handled' => $purchase !== null]);
    }
}
