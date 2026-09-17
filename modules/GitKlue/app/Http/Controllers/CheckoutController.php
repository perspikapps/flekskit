<?php

/**
 * CheckoutController
 *
 * @description Opens a Paddle checkout for a repository slot or a lifetime tier.
 *              The price is never taken from the request - only the product name
 *              is, and the Action resolves the rest from the buyer's tier.
 */

namespace Modules\GitKlue\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use Modules\GitKlue\Actions\CreatePaddleCheckout;
use Modules\GitKlue\Models\Repo;
use RuntimeException;

class CheckoutController extends Controller
{
    /**
     * Create a Paddle transaction and hand the checkout back to the client.
     */
    public function __invoke(Request $request, CreatePaddleCheckout $createPaddleCheckout): JsonResponse
    {
        $validated = $request->validate([
            'product' => ['required', 'string', 'in:'.implode(',', CreatePaddleCheckout::PRODUCTS)],
            'repo_id' => ['nullable', 'integer'],
        ]);

        $repo = isset($validated['repo_id'])
            ? Repo::query()->ownedBy($request->user())->whereKey($validated['repo_id'])->first()
            : null;

        try {
            return response()->json($createPaddleCheckout->handle($request->user(), $validated['product'], $repo));
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }
    }
}
