<?php

/**
 * ResolveExtraRepoPrice Action
 *
 * @description Resolves, server-side, what an additional repository slot costs
 *              the given user: EUR 2 on free, EUR 1 on hobby, nothing on pro
 *              (which has unlimited repositories and never needs to buy a slot).
 *              The client never supplies the price.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Enums\Tier;

class ResolveExtraRepoPrice
{
    public function __construct(private readonly ResolveUserTier $resolveUserTier) {}

    /**
     * Resolve the price of one extra repository slot.
     *
     * @param  User  $user  The prospective buyer
     * @param  Tier|null  $tier  Pre-resolved tier, when the caller already has it
     * @return array{tier: Tier, amount_cents: int, currency: string, price_id: string|null, purchasable: bool}
     */
    public function handle(User $user, ?Tier $tier = null): array
    {
        $tier ??= $this->resolveUserTier->handle($user);

        $amount = (int) config("gitklue.pricing.extra_repo.{$tier->value}", 0);

        return [
            'tier' => $tier,
            'amount_cents' => $amount,
            'currency' => (string) config('gitklue.pricing.currency', 'EUR'),
            'price_id' => $this->priceId($tier),
            'purchasable' => ! $tier->hasUnlimitedRepos(),
        ];
    }

    /**
     * Map the tier onto the Paddle price identifier for an extra repo.
     */
    private function priceId(Tier $tier): ?string
    {
        return match ($tier) {
            Tier::Hobby => config('gitklue.paddle.prices.extra_repo_hobby'),
            Tier::Free => config('gitklue.paddle.prices.extra_repo'),
            Tier::Pro => null,
        };
    }
}
