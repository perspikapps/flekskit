<?php

/**
 * EntitlementFactory
 *
 * @description Factory for GitKlue lifetime entitlements.
 */

namespace Modules\GitKlue\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Models\Entitlement;

/**
 * @extends Factory<Entitlement>
 */
class EntitlementFactory extends Factory
{
    /**
     * @var class-string<Entitlement>
     */
    protected $model = Entitlement::class;

    /**
     * Default attribute state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tier' => Tier::Hobby,
            'granted_at' => now(),
            'paddle_transaction_id' => 'txn_'.$this->faker->unique()->bothify('##########'),
        ];
    }

    /**
     * Grant the Hobby tier.
     */
    public function hobby(): static
    {
        return $this->state(fn () => ['tier' => Tier::Hobby]);
    }

    /**
     * Grant the Pro tier.
     */
    public function pro(): static
    {
        return $this->state(fn () => ['tier' => Tier::Pro]);
    }
}
