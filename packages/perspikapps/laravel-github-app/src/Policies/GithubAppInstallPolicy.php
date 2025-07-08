<?php

namespace Perspikapps\LaravelGithubApp\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Traits\HasGlobalAdminAuthorization;

/**
 * GitHub App Install Policy
 *
 * @description Handles authorization for GitHub App installation management.
 * This policy enforces multi-tenant access control:
 * - Global administrators can manage all installations
 * - Tenant owners can only manage installations within their tenant
 * - Regular users can only manage their own installations within their tenant
 */
class GithubAppInstallPolicy
{
    use HandlesAuthorization;
    use HasGlobalAdminAuthorization;

    /**
     * Determine whether the user can view any GitHub App installations.
     */
    public function viewAny($user): Response
    {
        // Global admins can view all installations
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Tenant users can view installations within their tenant
        if ($this->hasCurrentTenant()) {
            return Response::allow();
        }

        return Response::deny('You must be within a tenant context to view GitHub App installations.');
    }

    /**
     * Determine whether the user can view the GitHub App installation.
     */
    public function view($user, GithubAppInstall $githubAppInstall): Response
    {
        // Global admins can view any installation
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Check if user can access this installation within their tenant
        if ($this->canAccessInstallation($user, $githubAppInstall)) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to view this GitHub App installation.');
    }

    /**
     * Determine whether the user can create GitHub App installations.
     */
    public function create($user): Response
    {
        // Global admins can create installations
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Tenant users can create installations within their tenant
        if ($this->hasCurrentTenant()) {
            return Response::allow();
        }

        return Response::deny('You must be within a tenant context to create GitHub App installations.');
    }

    /**
     * Determine whether the user can update the GitHub App installation.
     */
    public function update($user, GithubAppInstall $githubAppInstall): Response
    {
        // Global admins can update any installation
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Check if user can access this installation within their tenant
        if ($this->canAccessInstallation($user, $githubAppInstall)) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to update this GitHub App installation.');
    }

    /**
     * Determine whether the user can delete the GitHub App installation.
     */
    public function delete($user, GithubAppInstall $githubAppInstall): Response
    {
        // Global admins can delete any installation
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Check if user can access this installation within their tenant
        if ($this->canAccessInstallation($user, $githubAppInstall)) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to delete this GitHub App installation.');
    }

    /**
     * Determine whether the user can restore the GitHub App installation.
     */
    public function restore($user, GithubAppInstall $githubAppInstall): Response
    {
        // Global admins can restore any installation
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Check if user can access this installation within their tenant
        if ($this->canAccessInstallation($user, $githubAppInstall)) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to restore this GitHub App installation.');
    }

    /**
     * Determine whether the user can permanently delete the GitHub App installation.
     */
    public function forceDelete($user, GithubAppInstall $githubAppInstall): Response
    {
        // Only global admins can permanently delete installations
        return $this->isGlobalAdmin($user)
            ? Response::allow()
            : Response::deny('Only global administrators can permanently delete GitHub App installations.');
    }

    /**
     * Determine whether the user can replicate the GitHub App installation.
     */
    public function replicate($user, GithubAppInstall $githubAppInstall): Response
    {
        // Global admins can replicate any installation
        if ($this->isGlobalAdmin($user)) {
            return Response::allow();
        }

        // Check if user can access this installation within their tenant
        if ($this->canAccessInstallation($user, $githubAppInstall)) {
            return Response::allow();
        }

        return Response::deny('You do not have permission to replicate this GitHub App installation.');
    }

    /**
     * Check if user can access the given installation.
     */
    private function canAccessInstallation($user, GithubAppInstall $githubAppInstall): bool
    {
        $tenant = $this->getCurrentTenant();

        if (! $tenant) {
            return false;
        }

        // Check if installation belongs to the current tenant
        if ($githubAppInstall->tenant_id !== $tenant->id) {
            return false;
        }

        // Check if the GitHub App is visible to the current tenant for any module
        $isVisible = GithubAppVisibility::where('github_app_id', $githubAppInstall->app_id)
            ->where('tenant_id', $tenant->id)
            ->where('is_enabled', true)
            ->exists();

        return $isVisible;
    }

    /**
     * Check if we have a current tenant.
     */
    private function hasCurrentTenant(): bool
    {
        return $this->getCurrentTenant() !== null;
    }

    /**
     * Get the current tenant.
     */
    private function getCurrentTenant()
    {
        return \Filament\Facades\Filament::getTenant();
    }
}
