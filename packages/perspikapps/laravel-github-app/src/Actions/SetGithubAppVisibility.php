<?php

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Database\Eloquent\Model;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * Set GitHub App Visibility Action.
 *
 * Creates or updates a single tenant's visibility record for a GitHub App.
 * It decides whether that tenant can see and connect the app while the app is
 * private, and has no effect while the app is public.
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
