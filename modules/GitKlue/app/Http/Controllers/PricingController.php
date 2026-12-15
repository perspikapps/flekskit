<?php

/**
 * PricingController
 *
 * @description The public pricing page: free, extra repository, Hobby and Pro.
 *              Signed-in visitors see the price that actually applies to them.
 */

namespace Modules\GitKlue\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\GitKlue\Actions\ResolveExtraRepoPrice;
use Modules\GitKlue\Actions\ResolveUserTier;
use Modules\GitKlue\Enums\Tier;

class PricingController extends Controller
{
    /**
     * Render the pricing tiers.
     */
    public function __invoke(Request $request, ResolveUserTier $resolveUserTier, ResolveExtraRepoPrice $resolveExtraRepoPrice): View
    {
        $user = $request->user();
        $tier = $user ? $resolveUserTier->handle($user) : Tier::Free;

        return view('gitklue::pricing', [
            'tier' => $tier,
            'signedIn' => $user !== null,
            'extraRepoPrice' => $user
                ? $resolveExtraRepoPrice->handle($user, $tier)
                : [
                    'tier' => Tier::Free,
                    'amount_cents' => (int) config('gitklue.pricing.extra_repo.free'),
                    'currency' => (string) config('gitklue.pricing.currency', 'EUR'),
                    'price_id' => null,
                    'purchasable' => true,
                ],
            'tierPrices' => (array) config('gitklue.pricing.tiers'),
            'currency' => (string) config('gitklue.pricing.currency', 'EUR'),
        ]);
    }
}
