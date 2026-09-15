<?php

/**
 * BuildGithubAppManifest Action
 *
 * @description Builds the GitHub App manifest array used to create a GitHub
 *              App via GitHub's manifest flow (https://github.com/settings/apps/new).
 *              Pure data-building, no I/O — the caller is responsible for
 *              submitting the manifest to GitHub.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

class BuildGithubAppManifest
{
    /**
     * Build the manifest array for a new GitHub App.
     *
     * @param  string  $name  The desired GitHub App name (must be unique on GitHub).
     * @param  string  $url  The homepage URL for the App.
     * @param  string  $webhookUrl  The URL GitHub should deliver webhook events to.
     * @param  string  $redirectUrl  The URL GitHub redirects to (with `code` and `state`) after creation.
     * @param  string  $setupUrl  The URL GitHub redirects to after the App is installed.
     * @param  array|null  $permissions  Requested permissions. Defaults to `github-app.manifest.default_permissions`.
     * @param  array|null  $events  Subscribed webhook events. Defaults to `github-app.manifest.default_events`.
     * @return array<string, mixed>
     */
    public function handle(
        string $name,
        string $url,
        string $webhookUrl,
        string $redirectUrl,
        string $setupUrl,
        ?array $permissions = null,
        ?array $events = null,
    ): array {
        return [
            'name' => $name,
            'url' => $url,
            'hook_attributes' => [
                'url' => $webhookUrl,
            ],
            'redirect_url' => $redirectUrl,
            'setup_url' => $setupUrl,
            'setup_on_update' => true,
            'public' => (bool) config('github-app.manifest.public', false),
            'default_permissions' => $permissions ?? config('github-app.manifest.default_permissions', []),
            'default_events' => $events ?? config('github-app.manifest.default_events', []),
        ];
    }
}
