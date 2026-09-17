<?php

/**
 * CreatePaddleCheckout Action
 *
 * @description Opens a Paddle transaction for a one-time purchase. The product
 *              the caller names is resolved to a price server-side from the
 *              buyer's current tier, so a client cannot ask for the discounted
 *              extra-repo price or the Hobby-to-Pro upgrade price it is not
 *              entitled to.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Repo;
use RuntimeException;

class CreatePaddleCheckout
{
    /**
     * Products GitKlue sells, all one-time payments.
     */
    public const PRODUCTS = ['extra_repo', 'hobby', 'pro'];

    public function __construct(
        private readonly ResolveUserTier $resolveUserTier,
        private readonly ResolveExtraRepoPrice $resolveExtraRepoPrice,
    ) {}

    /**
     * Create a Paddle transaction and return what the checkout needs.
     *
     * @param  User  $user  The buyer
     * @param  string  $product  One of self::PRODUCTS
     * @param  Repo|null  $repo  The repository being unlocked, for `extra_repo`
     * @return array{transaction_id: string, checkout_url: string|null, price_id: string, amount_cents: int, currency: string, product: string}
     *
     * @throws InvalidArgumentException When the product is unknown or not purchasable for this user
     */
    public function handle(User $user, string $product, ?Repo $repo = null): array
    {
        if (! in_array($product, self::PRODUCTS, true)) {
            throw new InvalidArgumentException("GitKlue: unknown product \"{$product}\".");
        }

        $tier = $this->resolveUserTier->handle($user);
        [$priceId, $amount] = $this->resolvePrice($user, $product, $tier, $repo);

        $response = Http::withToken((string) config('gitklue.paddle.api_key'))
            ->acceptJson()
            ->post(rtrim((string) config('gitklue.paddle.api_url'), '/').'/transactions', [
                'items' => [['price_id' => $priceId, 'quantity' => 1]],
                'custom_data' => array_filter([
                    'user_id' => (string) $user->getKey(),
                    'product' => $product,
                    'repo_id' => $repo?->getKey() ? (string) $repo->getKey() : null,
                ]),
            ]);

        if ($response->failed()) {
            throw new RuntimeException("GitKlue: Paddle refused the transaction ({$response->status()}).");
        }

        return [
            'transaction_id' => (string) $response->json('data.id'),
            'checkout_url' => $response->json('data.checkout.url'),
            'price_id' => $priceId,
            'amount_cents' => $amount,
            'currency' => (string) config('gitklue.pricing.currency', 'EUR'),
            'product' => $product,
        ];
    }

    /**
     * Resolve the Paddle price and its amount for this buyer.
     *
     * @return array{0: string, 1: int}
     */
    private function resolvePrice(User $user, string $product, Tier $tier, ?Repo $repo): array
    {
        if ($product === 'extra_repo') {
            if ($repo === null) {
                throw new InvalidArgumentException('GitKlue: an extra repository purchase needs the repository it unlocks.');
            }

            $price = $this->resolveExtraRepoPrice->handle($user, $tier);

            if (! $price['purchasable']) {
                throw new InvalidArgumentException('GitKlue: the Pro tier already includes unlimited repositories.');
            }

            return [$this->priceId($price['price_id'], 'extra repository'), $price['amount_cents']];
        }

        if ($product === 'hobby') {
            if ($tier->atLeast(Tier::Hobby)) {
                throw new InvalidArgumentException('GitKlue: this account already holds the Hobby tier or better.');
            }

            return [
                $this->priceId(config('gitklue.paddle.prices.hobby'), 'Hobby'),
                (int) config('gitklue.pricing.tiers.hobby'),
            ];
        }

        if ($tier === Tier::Pro) {
            throw new InvalidArgumentException('GitKlue: this account already holds the Pro tier.');
        }

        // Upgrading from Hobby charges only the difference to Pro.
        return $tier === Tier::Hobby
            ? [$this->priceId(config('gitklue.paddle.prices.hobby_to_pro'), 'Hobby to Pro upgrade'), (int) config('gitklue.pricing.tiers.hobby_to_pro')]
            : [$this->priceId(config('gitklue.paddle.prices.pro'), 'Pro'), (int) config('gitklue.pricing.tiers.pro')];
    }

    /**
     * Assert a Paddle price identifier is configured.
     */
    private function priceId(mixed $priceId, string $label): string
    {
        if (! filled($priceId)) {
            throw new RuntimeException("GitKlue: no Paddle price configured for the {$label} product.");
        }

        return (string) $priceId;
    }
}
