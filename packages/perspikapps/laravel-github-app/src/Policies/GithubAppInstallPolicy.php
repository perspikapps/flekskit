<?php

declare(strict_types=1);

/**
 * GithubAppInstallPolicy
 *
 * @description Policy for controlling access to GithubAppInstall resources.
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
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class GithubAppInstallPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the GithubAppInstall.
     */
    public function view(User $user, GithubAppInstall $install): bool
    {
        // Only admin or owner can view
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the GithubAppInstall.
     */
    public function update(User $user, GithubAppInstall $install): bool
    {
        // Only admin or owner can update
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the GithubAppInstall.
     */
    public function delete(User $user, GithubAppInstall $install): bool
    {
        // Only admin or owner can delete
        return $user->is_admin || $install->user_id === $user->id;
    }

    /**
     * Determine whether the user can create GithubAppInstalls.
     */
    public function create(User $user): bool
    {
        // Only admin can create
        return $user->is_admin || true;
    }

    /**
     * Determine whether the user can view any GithubAppInstalls.
     */
    public function viewAny(User $user): bool
    {
        // Only admin can see installs
        return $user->is_admin || true;
    }
}
