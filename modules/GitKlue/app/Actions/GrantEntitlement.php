<?php

/**
 * GrantEntitlement Action
 *
 * @description Writes a user's lifetime tier. Tiers only ever move upwards, so a
 *              late or out-of-order webhook can never demote a Pro account back
 *              to Hobby.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;

class GrantEntitlement
{
    /**
     * Grant a tier to a user.
     *
     * @param  User|int  $user  The user, or their identifier
     * @param  Tier  $tier  The tier being granted
     * @param  string|null  $transactionId  Paddle transaction that paid for it
     */
    public function handle(User|int $user, Tier $tier, ?string $transactionId = null): Entitlement
    {
        $userId = $user instanceof User ? (int) $user->getKey() : $user;

        $entitlement = Entitlement::firstOrNew(['user_id' => $userId]);

        if ($entitlement->exists && $entitlement->tier instanceof Tier && $entitlement->tier->rank() >= $tier->rank()) {
            return $entitlement;
        }

        $entitlement->fill([
            'tier' => $tier,
            'granted_at' => now(),
            'paddle_transaction_id' => $transactionId ?? $entitlement->paddle_transaction_id,
        ])->save();

        return $entitlement;
    }
}
