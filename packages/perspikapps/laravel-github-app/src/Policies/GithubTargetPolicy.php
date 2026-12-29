<?php

/**
 * GithubTargetPolicy
 *
 * @description Who may disconnect a GitHub account: the person who connected it, and
 *              whoever passes the `manage-github-apps` gate.
 */

namespace Perspikapps\LaravelGithubApp\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class GithubTargetPolicy
{
    /**
     * Determine whether the user can disconnect the account. An organisation has no
     * connection of its own: it follows the account that brought it.
     */
    public function disconnect(Authenticatable $user, GithubTarget $target): bool
    {
        return $target->owner_id !== null
            && $target->github_target_type !== 'organization'
            && ($target->owner_id === $user->getAuthIdentifier() || Gate::forUser($user)->allows('manage-github-apps'));
    }
}
