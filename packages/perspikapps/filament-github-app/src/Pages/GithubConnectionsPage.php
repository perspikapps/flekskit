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
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class GithubConnectionsPage extends Page
{
    protected string $view = 'filament-github-app::pages.github-connections';

    protected static ?string $title = 'GitHub connections';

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
     * GithubTarget records connected in the current tenant.
     *
     * @var Collection<int, GithubTarget>
     */
    public Collection $targets;

    public function mount(): void
    {
        $tenant = filament()->getTenant();

        // An app registered by ID only has no client ID yet, so nobody can connect to it.
        $this->apps = GithubAppModel::query()
            ->visibleForTenant($tenant)
            ->whereNotNull('client_id')
            ->get();

        $this->targets = GithubTarget::query()
            ->visibleForTenant($tenant)
            ->with(['app', 'repositories'])
            ->get();
    }

    /**
     * Tell the user who will see what they connect here, as decided by GithubTarget::visibleForTenant().
     */
    public function getAudienceNotice(): string
    {
        $tenant = filament()->getTenant();

        $audience = ! $tenant || $tenant->personal_team
            ? __('Only you will see the accounts you connect here, and their repositories.')
            : __('Everyone in :team will see the accounts you connect here, and their repositories.', ['team' => $tenant->name]);

        return $tenant
            ? $audience.' '.__('An account can be connected in one place at a time: connecting it again from another team moves it there.')
            : $audience;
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
