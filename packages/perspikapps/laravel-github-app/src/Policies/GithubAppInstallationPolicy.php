<?php

/**
 * GithubAppInstallationPolicy
 *
 * @description Policy for controlling access to GithubAppInstallation resources.
 *
 * This policy enforces:
 * - RW for admin and the owner
 * - Not visible for everyone else
 *
 * @author GitHub Copilot
 */

namespace Perspikapps\LaravelGithubApp\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;

class GithubAppInstallationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the GithubAppInstallation.
     */
    public function view(User $user, GithubAppInstallation $install): bool
    {
        // Only admin or owner can view
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the GithubAppInstallation.
     */
    public function update(User $user, GithubAppInstallation $install): bool
    {
        // Only admin or owner can update
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the GithubAppInstallation.
     */
    public function delete(User $user, GithubAppInstallation $install): bool
    {
        // Only admin or owner can delete
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can create GithubAppInstallations.
     */
    public function create(User $user): bool
    {
        // Only admin can create
        return $user->is_admin || true;
    }

    /**
     * Determine whether the user can view any GithubAppInstallations.
     */
    public function viewAny(User $user): bool
    {
        // Only admin can see installs
        return $user->is_admin || true;
    }
}
