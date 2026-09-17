<?php

/**
 * ListRepositoryCommits Action
 *
 * @description Fetches the commits backing the git graph. Author and date-range
 *              filtering map onto GitHub's `author`, `since` and `until` query
 *              parameters and are gated to Hobby and above, server-side.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Support\GithubUserClient;

class ListRepositoryCommits
{
    public function __construct(
        private readonly AuthorizeRepositoryAccess $authorize,
        private readonly ResolveUserTier $resolveUserTier,
    ) {}

    /**
     * Fetch commits for a branch, optionally filtered by author and date range.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     * @param  array{branch?: string|null, author?: string|null, since?: string|null, until?: string|null, page?: int}  $filters
     * @return Collection<int, array<string, mixed>>
     *
     * @throws FeatureNotAvailable When a free-tier user supplies author or date filters
     */
    public function handle(User $user, string $owner, string $name, array $filters = []): Collection
    {
        $tier = $this->resolveUserTier->handle($user);
        $this->authorize->handle($user, $owner, $name, $tier);

        $gated = array_filter([
            'author' => $filters['author'] ?? null,
            'since' => $filters['since'] ?? null,
            'until' => $filters['until'] ?? null,
        ], fn ($value) => filled($value));

        if ($gated !== [] && ! $tier->canFilter()) {
            throw new FeatureNotAvailable('Commit filtering', $tier, Tier::Hobby);
        }

        $query = array_merge($gated, array_filter([
            'sha' => $filters['branch'] ?? null,
        ], fn ($value) => filled($value)), [
            'per_page' => min((int) config('gitklue.github.per_page', 100), (int) config('gitklue.graph.max_commits', 200)),
            'page' => max(1, (int) ($filters['page'] ?? 1)),
        ]);

        return collect(GithubUserClient::for($user)->get("/repos/{$owner}/{$name}/commits", $query))
            ->map(fn (array $commit) => [
                'sha' => (string) ($commit['sha'] ?? ''),
                'short_sha' => mb_substr((string) ($commit['sha'] ?? ''), 0, 7),
                'parents' => collect($commit['parents'] ?? [])->pluck('sha')->filter()->values()->all(),
                'message' => (string) ($commit['commit']['message'] ?? ''),
                'subject' => str((string) ($commit['commit']['message'] ?? ''))->before("\n")->toString(),
                'author_name' => $commit['commit']['author']['name'] ?? null,
                'author_login' => $commit['author']['login'] ?? null,
                'author_avatar' => $commit['author']['avatar_url'] ?? null,
                'authored_at' => $commit['commit']['author']['date'] ?? null,
            ])
            ->values();
    }
}
