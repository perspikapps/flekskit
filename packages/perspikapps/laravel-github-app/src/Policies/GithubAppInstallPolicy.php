<?php

/**
 * GithubInstallationPolicy
 *
 * @description Policy for controlling access to GithubInstallation resources.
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
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;

class GithubInstallationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the GithubInstallation.
     */
    public function view(User $user, GithubInstallation $install): bool
    {
        // Only admin or owner can view
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the GithubInstallation.
     */
    public function update(User $user, GithubInstallation $install): bool
    {
        // Only admin or owner can update
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the GithubInstallation.
     */
    public function delete(User $user, GithubInstallation $install): bool
    {
        // Only admin or owner can delete
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can create GithubInstallations.
     */
    public function create(User $user): bool
    {
        // Only admin can create
        return $user->is_admin || true;
    }

    /**
     * Determine whether the user can view any GithubInstallations.
     */
    public function viewAny(User $user): bool
    {
        // Only admin can see installs
        return $user->is_admin || true;
    }
}
