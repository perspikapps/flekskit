<?php

/**
 * GithubAppPolicy
 *
 * @description GitHub Apps hold the credentials of the whole host, so only the people
 *              allowed by the `manage-github-apps` gate may see or change them. Teams
 *              get at their apps through GithubApp::visibleForTenant().
 */

namespace Perspikapps\LaravelGithubApp\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class GithubAppPolicy
{
    /**
     * Determine whether the user can list GithubApps.
     */
    public function viewAny(Authenticatable $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can view the GithubApp.
     */
    public function view(Authenticatable $user, GithubApp $app): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can create GithubApps.
     */
    public function create(Authenticatable $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can update the GithubApp.
     */
    public function update(Authenticatable $user, GithubApp $app): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can delete the GithubApp.
     */
    public function delete(Authenticatable $user, GithubApp $app): bool
    {
        return $this->manages($user);
    }

    /**
     * Ask the gate that the host application can redefine.
     */
    protected function manages(Authenticatable $user): bool
    {
        return Gate::forUser($user)->allows('manage-github-apps');
    }
}
