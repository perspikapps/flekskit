<?php

namespace Perspikapps\LaravelFlyio\Actions;

use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Delete an account. Applications veto the deletion of accounts they still
 * use by returning false from a `deleting` model listener.
 */
class DeleteFlyAccount
{
    public function handle(FlyAccount $account): void
    {
        if ($account->delete() === false) {
            throw new FlyException("{$account->name} is still in use and cannot be deleted.");
        }
    }
}
