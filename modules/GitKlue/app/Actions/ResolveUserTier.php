<?php

/**
 * ResolveUserTier Action
 *
 * @description Resolves the lifetime tier a user currently holds. A user with no
 *              entitlement row is on the free tier.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;

class ResolveUserTier
{
    /**
     * Resolve the user's tier.
     *
     * @param  User  $user  The user whose entitlement is being read
     */
    public function handle(User $user): Tier
    {
        $entitlement = Entitlement::query()
            ->where('user_id', $user->getKey())
            ->first();

        return $entitlement?->tier ?? Tier::Free;
    }
}
