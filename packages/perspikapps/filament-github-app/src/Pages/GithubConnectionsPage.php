<?php

/**
 * GithubConnectionsPage
 *
 * @description Dedicated user-facing Filament page for managing GitHub App connections.
 *
 *              Layout:
 *                1. "Connect" buttons at the top — one per active GitHub App configured
 *                   in the system.  Clicking one opens the GitHub OAuth flow in a
 *                   popup window so the user can authorise the App for their team.
 *
 *                2. A collapsible list of already-connected apps (GithubTarget records
 *                   scoped to the current team), each expanding to show the repositories
 *                   that are accessible through that connection.
 */

namespace Perspikapps\FilamentGithubApp\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Perspikapps\LaravelGithubApp\Actions\RefreshAppInstallationRepositories;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class GithubConnectionsPage extends Page
{
    protected string $view = 'filament-github-app::pages.github-connections';

    protected static ?string $navigationLabel = 'Connections';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'github-connections';

    /**
     * All active GitHub Apps — used to render the "Connect" buttons.
     *
     * @var Collection<int, GithubAppModel>
     */
    public Collection $apps;

    /**
     * GithubTarget records that belong to the current tenant, including their
     * installations and repositories (loaded eagerly).
     *
     * @var Collection<int, GithubTarget>
     */
    public Collection $targets;

    public function mount(): void
    {
        $this->loadConnections();
    }

    /**
     * Re-fetch the tenant's connected apps/targets and sync their accessible
     * repositories. Called on initial mount, and again from the browser once
     * the page regains focus (e.g. after the user completes the OAuth flow
     * in the "Connect" popup and switches back to this tab), so a freshly
     * authorised app's repositories show up without a manual page reload.
     */
    public function loadConnections(): void
    {
        $tenantId = filament()->getTenant()?->id;

        $this->apps = GithubAppVisibility::query()
            ->where('tenant_id', $tenantId)
            ->where('enabled', true)
            ->with('githubApp')
            ->get()
            ->pluck('githubApp');

        $this->targets = GithubAppVisibility::query()
            ->where('tenant_id', $tenantId)
            ->where('enabled', true)
            ->with('githubApp.targets.installations')
            ->get()
            ->pluck('githubApp.targets')
            ->flatten();

        $this->refreshAccessibleRepositories();
    }

    /**
     * Pull the current repository list from the GitHub API for every
     * installation behind this tenant's connected targets, so the page
     * always reflects what is actually accessible rather than whatever was
     * last synced by a webhook. Failures are handled (and logged) inside
     * the action itself and never interrupt rendering the page.
     */
    protected function refreshAccessibleRepositories(): void
    {
        foreach ($this->targets as $target) {
            foreach ($target->installations as $installation) {
                app(RefreshAppInstallationRepositories::class)->handle($installation);
            }
        }
    }

    /**
     * Resolve the internal URL a repository should link to (e.g. a
     * module-level "view" or "create" page), if a consumer has registered
     * one via FilamentGithubApp::resolveRepositoryLinkUsing(). Returns null
     * when no internal destination applies, so callers fall back to the
     * repository's external GitHub URL.
     */
    public function getInternalRepositoryLink(GithubRepository $repo): ?string
    {
        return app('filament-github-app')->getRepositoryLink($repo);
    }

    /**
     * Build a safe, clickable GitHub URL for a repository record.
     * Encodes each path segment individually, preserving the literal slash.
     */
    public function getRepositoryUrl(GithubRepository $repo): string
    {
        if ($repo->url) {
            return $repo->url;
        }

        $fullName = $repo->full_name ?? '';

        if (! str_contains($fullName, '/')) {
            return '#';
        }

        [$owner, $name] = explode('/', $fullName, 2);

        return 'https://github.com/'.rawurlencode($owner).'/'.rawurlencode($name);
    }

    /**
     * Generate the OAuth URL for a given app so the user can (re-)connect it.
     */
    public function getConnectUrl(GithubAppModel $app): string
    {
        try {
            return GithubApp::getAuthorizationUrl($app->id);
        } catch (\Throwable) {
            return '#';
        }
    }
}
