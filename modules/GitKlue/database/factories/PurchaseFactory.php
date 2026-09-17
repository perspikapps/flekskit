<?php

/**
 * PurchaseFactory
 *
 * @description Factory for GitKlue Paddle purchases.
 */

namespace Modules\GitKlue\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\GitKlue\Models\Purchase;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * @var class-string<Purchase>
     */
    protected $model = Purchase::class;

    /**
     * Default attribute state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'repo_id' => null,
            'paddle_transaction_id' => 'txn_'.$this->faker->unique()->bothify('##########'),
            'product' => 'extra_repo',
            'amount_cents' => 200,
            'currency' => 'EUR',
            'status' => 'completed',
        ];
    }
}
