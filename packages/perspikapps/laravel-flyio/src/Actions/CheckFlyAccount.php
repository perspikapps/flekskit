<?php

namespace Perspikapps\LaravelFlyio\Actions;

use Perspikapps\LaravelFlyio\Models\FlyAccount;
use Throwable;

/**
 * Verify an account's token can reach its organisation and record the outcome.
 */
class CheckFlyAccount
{
    public function handle(FlyAccount $account): bool
    {
        try {
            $ok = $account->client()->ping();
            $error = $ok ? null : 'Fly.io rejected the token or organisation.';
        } catch (Throwable $e) {
            $ok = false;
            $error = $e->getMessage();
        }

        $account->forceFill(['last_checked_at' => now(), 'last_error' => $error])->save();

        return $ok;
    }
}
