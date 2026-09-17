<?php

/**
 * RepoController
 *
 * @description Repository list, repository connection and the repository graph
 *              screen. Holds no business logic - every decision is delegated to
 *              an Action.
 */

namespace Modules\GitKlue\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Modules\GitKlue\Actions\AddRepository;
use Modules\GitKlue\Actions\BuildCommitGraph;
use Modules\GitKlue\Actions\ListRepositoryBranches;
use Modules\GitKlue\Actions\ListRepositoryCommits;
use Modules\GitKlue\Actions\ListRepositoryWorkflows;
use Modules\GitKlue\Actions\ListUserRepositories;
use Modules\GitKlue\Actions\ResolveExtraRepoPrice;
use Modules\GitKlue\Actions\ResolveUserTier;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Exceptions\GithubRateLimitExceeded;
use Modules\GitKlue\Exceptions\MissingGithubConnection;
use Modules\GitKlue\Exceptions\RepositoryLocked;
use Modules\GitKlue\Models\Repo;
use Modules\GitKlue\Support\GithubUserClient;

class RepoController extends Controller
{
    /**
     * List the user's connected repositories, free and paywalled alike.
     */
    public function index(Request $request, ResolveUserTier $resolveUserTier, ResolveExtraRepoPrice $resolveExtraRepoPrice): View
    {
        $user = $request->user();
        $tier = $resolveUserTier->handle($user);

        return view('gitklue::repos.index', [
            'tier' => $tier,
            'repos' => Repo::query()->ownedBy($user)->orderByDesc('is_first_free')->orderBy('owner')->orderBy('name')->get(),
            'extraRepoPrice' => $resolveExtraRepoPrice->handle($user, $tier),
            'connected' => GithubUserClient::for($user)->isConnected(),
        ]);
    }

    /**
     * Show the GitHub repositories available to connect.
     */
    public function connect(Request $request, ListUserRepositories $listUserRepositories): View
    {
        $user = $request->user();

        try {
            $available = $listUserRepositories->handle($user, (int) $request->integer('page', 1), $request->string('q')->toString() ?: null);
            $error = null;
        } catch (MissingGithubConnection|GithubRateLimitExceeded $exception) {
            $available = collect();
            $error = $exception->getMessage();
        }

        return view('gitklue::repos.connect', [
            'available' => $available,
            'connectedFullNames' => Repo::query()->ownedBy($user)->get()->map->full_name->all(),
            'error' => $error,
            'search' => $request->string('q')->toString(),
        ]);
    }

    /**
     * Connect a repository to the user's account.
     */
    public function store(Request $request, AddRepository $addRepository): RedirectResponse
    {
        $validated = $request->validate([
            'owner' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_.-]+$/'],
            'name' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_.-]+$/'],
            'github_id' => ['nullable', 'integer'],
            'default_branch' => ['nullable', 'string', 'max:255'],
            'private' => ['nullable', 'boolean'],
        ]);

        $repo = $addRepository->handle(
            $request->user(),
            $validated['owner'],
            $validated['name'],
            [
                'id' => $validated['github_id'] ?? null,
                'default_branch' => $validated['default_branch'] ?? null,
                'private' => $validated['private'] ?? null,
            ],
        );

        return redirect()
            ->route('gitklue.repos.index')
            ->with('status', "{$repo->full_name} connected.");
    }

    /**
     * Render the repository's commit graph.
     */
    public function show(
        Request $request,
        string $owner,
        string $name,
        ResolveUserTier $resolveUserTier,
        ListRepositoryBranches $listRepositoryBranches,
        ListRepositoryCommits $listRepositoryCommits,
        BuildCommitGraph $buildCommitGraph,
        ListRepositoryWorkflows $listRepositoryWorkflows,
    ): View|RedirectResponse {
        $user = $request->user();
        $tier = $resolveUserTier->handle($user);

        $filters = [
            'branch' => $request->string('branch')->toString() ?: null,
            'author' => $request->string('author')->toString() ?: null,
            'since' => $request->string('since')->toString() ?: null,
            'until' => $request->string('until')->toString() ?: null,
        ];

        $branchFilter = $request->string('branch_filter')->toString() ?: null;

        try {
            $branches = $listRepositoryBranches->handle($user, $owner, $name, $tier->canFilter() ? $branchFilter : null);
            $commits = $listRepositoryCommits->handle($user, $owner, $name, $tier->canFilter() ? $filters : ['branch' => $filters['branch']]);
            $notice = null;
        } catch (RepositoryLocked $exception) {
            return redirect()->route('gitklue.repos.index')->with('locked', $exception->getMessage());
        } catch (FeatureNotAvailable|GithubRateLimitExceeded|MissingGithubConnection $exception) {
            $branches = collect();
            $commits = collect();
            $notice = $exception->getMessage();
        }

        return view('gitklue::repos.show', [
            'repo' => Repo::query()->ownedBy($user)->where('owner', $owner)->where('name', $name)->first(),
            'owner' => $owner,
            'name' => $name,
            'tier' => $tier,
            'branches' => $branches,
            'commits' => $commits,
            'graph' => $buildCommitGraph->handle($commits),
            'filters' => $filters,
            'branchFilter' => $branchFilter,
            'notice' => $notice,
            'workflows' => $this->workflows($listRepositoryWorkflows, $request, $owner, $name),
        ]);
    }

    /**
     * Pro-only workflow list; an empty collection for everyone else.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function workflows(ListRepositoryWorkflows $listRepositoryWorkflows, Request $request, string $owner, string $name)
    {
        try {
            return $listRepositoryWorkflows->handle($request->user(), $owner, $name);
        } catch (FeatureNotAvailable|GithubRateLimitExceeded|MissingGithubConnection|RepositoryLocked) {
            return collect();
        }
    }
}
