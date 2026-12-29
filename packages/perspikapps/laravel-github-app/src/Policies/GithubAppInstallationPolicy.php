<?php

/**
 * GithubAppInstallationPolicy
 *
 * @description An installation may be seen and changed by the people allowed by the
 *              `manage-github-apps` gate and by the owner of the GitHub account it is on.
 */

namespace Perspikapps\LaravelGithubApp\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubAppInstallationPolicy
{
    /**
     * Determine whether the user can list every GithubAppInstallation.
     */
    public function viewAny(Authenticatable $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can view the GithubAppInstallation.
     */
    public function view(Authenticatable $user, GithubAppInstallation $install): bool
    {
        return $this->manages($user) || $this->owns($user, $install);
    }

    /**
     * Determine whether the user can create GithubAppInstallations.
     */
    public function create(Authenticatable $user): bool
    {
        return $this->manages($user);
    }

    /**
     * Determine whether the user can update the GithubAppInstallation.
     */
    public function update(Authenticatable $user, GithubAppInstallation $install): bool
    {
        return $this->manages($user) || $this->owns($user, $install);
    }

    /**
     * Determine whether the user can delete the GithubAppInstallation.
     */
    public function delete(Authenticatable $user, GithubAppInstallation $install): bool
    {
        return $this->manages($user) || $this->owns($user, $install);
    }

    /**
     * Ask the gate that the host application can redefine.
     */
    protected function manages(Authenticatable $user): bool
    {
        return Gate::forUser($user)->allows('manage-github-apps');
    }

    /**
     * Whether the user owns the GitHub account the app is installed on.
     */
    protected function owns(Authenticatable $user, GithubAppInstallation $install): bool
    {
        return $install->target?->owner_id !== null && $install->target->owner_id === $user->getAuthIdentifier();
    }
}
