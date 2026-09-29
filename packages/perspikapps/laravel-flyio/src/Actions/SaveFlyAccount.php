<?php

namespace Perspikapps\LaravelFlyio\Actions;

use Illuminate\Database\Eloquent\Model;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Create or update an account for an owner (null owner: platform account).
 * A blank token on update keeps the stored one; the owner never changes.
 */
class SaveFlyAccount
{
    /**
     * @param  array<string, mixed>  $data  name, org_slug, api_token, region, network, is_active
     */
    public function handle(array $data, ?Model $owner = null, ?FlyAccount $account = null): FlyAccount
    {
        $attributes = collect($data)
            ->only(['name', 'org_slug', 'api_token', 'region', 'network', 'is_active'])
            ->reject(fn ($value, $key) => $key === 'api_token' && blank($value))
            ->map(fn ($value, $key) => in_array($key, ['region', 'network'], true) && blank($value) ? null : $value)
            ->all();

        if ($account !== null) {
            $account->update($attributes);

            return $account;
        }

        return FlyAccount::create($attributes + [
            'owner_type' => $owner?->getMorphClass(),
            'owner_id' => $owner?->getKey(),
        ]);
    }
}
