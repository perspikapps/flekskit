<?php

/**
 * ListRepositoryBranches Action
 *
 * @description Lists a repository's branches for the graph header's branch
 *              selector. Filtering branches by name is a Hobby-and-above
 *              feature, enforced here rather than only hidden in the UI.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Exceptions\FeatureNotAvailable;
use Modules\GitKlue\Support\GithubUserClient;

class ListRepositoryBranches
{
    public function __construct(
        private readonly AuthorizeRepositoryAccess $authorize,
        private readonly ResolveUserTier $resolveUserTier,
    ) {}

    /**
     * Fetch the repository's branches, optionally filtered by name.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     * @param  string|null  $filter  Branch name substring (Hobby tier and above)
     * @return Collection<int, array{name: string, sha: string|null, protected: bool}>
     *
     * @throws FeatureNotAvailable When a free-tier user supplies a filter
     */
    public function handle(User $user, string $owner, string $name, ?string $filter = null): Collection
    {
        $tier = $this->resolveUserTier->handle($user);
        $this->authorize->handle($user, $owner, $name, $tier);

        if (filled($filter) && ! $tier->canFilter()) {
            throw new FeatureNotAvailable('Branch filtering', $tier, Tier::Hobby);
        }

        $branches = collect(GithubUserClient::for($user)->get("/repos/{$owner}/{$name}/branches", [
            'per_page' => (int) config('gitklue.github.per_page', 100),
        ]))->map(fn (array $branch) => [
            'name' => (string) ($branch['name'] ?? ''),
            'sha' => $branch['commit']['sha'] ?? null,
            'protected' => (bool) ($branch['protected'] ?? false),
        ]);

        if (filled($filter)) {
            $needle = mb_strtolower($filter);
            $branches = $branches->filter(fn (array $branch) => str_contains(mb_strtolower($branch['name']), $needle));
        }

        return $branches->values();
    }
}
