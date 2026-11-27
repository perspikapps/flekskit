<?php

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Database\Eloquent\Model;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * Set GitHub App Visibility Action.
 *
 * Creates or updates a single tenant's visibility record for a GitHub App -
 * the opt-in gate controlling whether that tenant can see/connect the app.
 * Mirrors SyncGithubAppVisibility's per-tenant updateOrCreate, for a single
 * app+tenant pair instead of the config-driven bulk sync.
 */
class SetGithubAppVisibility
{
    public function handle(int $githubAppId, Model $tenant, bool $enabled): GithubAppVisibility
    {
        return GithubAppVisibility::updateOrCreate(
            [
                'github_app_id' => $githubAppId,
                'tenant_type' => $tenant->getMorphClass(),
                'tenant_id' => $tenant->getKey(),
            ],
            ['enabled' => $enabled]
        );
    }
}
