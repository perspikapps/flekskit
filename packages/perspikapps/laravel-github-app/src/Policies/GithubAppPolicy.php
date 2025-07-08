<?php

namespace Perspikapps\LaravelGithubApp\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Traits\HasGlobalAdminAuthorization;

/**
 * GitHub App Policy
 *
 * @description Handles authorization for GitHub App management.
 * This policy enforces that only global administrators can manage GitHub Apps,
 * as they are tenant-agnostic resources.
 */
class GithubAppPolicy
{
    use HandlesAuthorization;
    use HasGlobalAdminAuthorization;

    /**
     * Determine whether the user can view any GitHub Apps.
     */
    public function viewAny($user): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can view GitHub Apps.');
    }

    /**
     * Determine whether the user can view the GitHub App.
     */
    public function view($user, GithubApp $githubApp): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can view this GitHub App.');
    }

    /**
     * Determine whether the user can create GitHub Apps.
     */
    public function create($user): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can create GitHub Apps.');
    }

    /**
     * Determine whether the user can update the GitHub App.
     */
    public function update($user, GithubApp $githubApp): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can update this GitHub App.');
    }

    /**
     * Determine whether the user can delete the GitHub App.
     */
    public function delete($user, GithubApp $githubApp): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can delete this GitHub App.');
    }

    /**
     * Determine whether the user can replicate the GitHub App.
     */
    public function replicate($user, GithubApp $githubApp): Response
    {
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can replicate GitHub Apps.');
    }
}
