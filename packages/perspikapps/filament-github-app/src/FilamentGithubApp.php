<?php

/**
 * FilamentGithubApp
 *
 * @description Package-wide singleton exposing extension points for host
 *              applications/modules, without creating a reverse dependency
 *              from this package onto any consuming module.
 */

namespace Perspikapps\FilamentGithubApp;

use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class FilamentGithubApp
{
    /**
     * Callback used to resolve the internal URL a repository entry on the
     * GithubConnectionsPage should link to (e.g. a "view" or "create" page
     * for a module-level record declared from that repository). Registered
     * by a consuming module/package via {@see resolveRepositoryLinkUsing()}.
     *
     * @var (\Closure(GithubRepository): (string|null))|null
     */
    protected ?\Closure $repositoryLinkResolver = null;

    /**
     * Register a callback that resolves a repository to an internal URL.
     * Return null from the callback to fall back to the repository's
     * external GitHub URL.
     *
     * @param  \Closure(GithubRepository): (string|null)  $callback
     */
    public function resolveRepositoryLinkUsing(\Closure $callback): void
    {
        $this->repositoryLinkResolver = $callback;
    }

    /**
     * Resolve the internal URL for a repository, if a resolver is registered.
     * Any exception raised by the resolver is swallowed so a misbehaving
     * consumer never breaks the Connections page.
     */
    public function getRepositoryLink(GithubRepository $repository): ?string
    {
        if (! $this->repositoryLinkResolver) {
            return null;
        }

        try {
            return ($this->repositoryLinkResolver)($repository);
        } catch (\Throwable) {
            return null;
        }
    }
}
