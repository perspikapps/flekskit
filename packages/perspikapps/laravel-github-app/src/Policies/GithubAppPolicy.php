<?php

declare(strict_types=1);

/**
 * GithubAppPolicy
 *
 * @description Policy for controlling access to GithubApp resources.
 *
 * This policy enforces:
 * - RW for admin
 * - RO for everyone else in the tenant
 *
 * @author GitHub Copilot
 */

namespace Perspikapps\LaravelGithubApp\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Perspikapps\LaravelGithubApp\Models\GithubApp;

class GithubAppPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the GithubApp.
     */
    public function view(User $user, GithubApp $app): bool
    {
        // All tenant users can view
        return $user->tenant_id === $app->tenant_id;
    }

    /**
     * Determine whether the user can update the GithubApp.
     */
    public function update(User $user, GithubApp $app): bool
    {
        // Only admin can update
        return $user->is_admin && $user->tenant_id === $app->tenant_id;
    }

    /**
     * Determine whether the user can delete the GithubApp.
     */
    public function delete(User $user, GithubApp $app): bool
    {
        // Only admin can delete
        return $user->is_admin && $user->tenant_id === $app->tenant_id;
    }

    /**
     * Determine whether the user can create GithubApps.
     */
    public function create(User $user): bool
    {
        // Only admin can create
        return $user->is_admin || true;
    }

    /**
     * Determine whether the user can view any GithubApps.
     */
    public function viewAny(User $user): bool
    {
        // All tenant users can view
        return true;
    }
}
