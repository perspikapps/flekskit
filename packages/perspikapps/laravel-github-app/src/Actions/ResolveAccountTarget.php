<?php

/**
 * ResolveAccountTarget
 *
 * @description Finds or creates the GithubTarget of the GitHub account an app is
 *              installed on. An organisation nobody owns yet is given to the local
 *              user who connected or installed it; the first one keeps it.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class ResolveAccountTarget
{
    /**
     * Resolve the target of a GitHub account.
     *
     * @param  int  $appId  The GitHub App installed on the account.
     * @param  array  $account  The `account` object of a GitHub installation (id, login, type).
     * @param  int|null  $ownerId  Local user who connected or installed the account, when known.
     */
    public function handle(int $appId, array $account, ?int $ownerId): GithubTarget
    {
        $target = GithubTarget::firstOrCreate(
            ['id' => (int) $account['id']],
            [
                'app_id' => $appId,
                'github_target_type' => strtolower($account['type'] ?? 'user'),
                'github_target_login' => $account['login'] ?? null,
            ]
        );

        // A personal account is only ever owned by the person who authorises it (AuthorizeApp).
        if ($ownerId && ! $target->owner_id && $target->app_id === $appId && $target->github_target_type === 'organization') {
            $target->update(['owner_id' => $ownerId]);
        }

        return $target;
    }
}
