<?php

namespace Perspikapps\LaravelGithubApp\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Traits\HasGlobalAdminAuthorization;

/**
 * GitHub App Visibility Policy
 *
 * @description Handles authorization for GitHub App visibility management.
 * This policy enforces that only global administrators can manage visibility rules,
 * as they control which apps are available to which tenants.
 */
class GithubAppVisibilityPolicy
{
    use HandlesAuthorization;
    use HasGlobalAdminAuthorization;

    /**
     * Determine whether the user can view any GitHub App visibility rules.
     */
    public function viewAny($user): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can view GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can view the GitHub App visibility rule.
     */
    public function view($user, GithubAppVisibility $githubAppVisibility): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can view GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can create GitHub App visibility rules.
     */
    public function create($user): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can create GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can update the GitHub App visibility rule.
     */
    public function update($user, GithubAppVisibility $githubAppVisibility): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can update GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can delete the GitHub App visibility rule.
     */
    public function delete($user, GithubAppVisibility $githubAppVisibility): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can delete GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can restore the GitHub App visibility rule.
     */
    public function restore($user, GithubAppVisibility $githubAppVisibility): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can restore GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can permanently delete the GitHub App visibility rule.
     */
    public function forceDelete($user, GithubAppVisibility $githubAppVisibility): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can permanently delete GitHub App visibility rules.');
    }

    /**
     * Determine whether the user can replicate the GitHub App visibility rule.
     */
    public function replicate($user, GithubAppVisibility $githubAppVisibility): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can replicate GitHub App visibility rules.');
    }
}
