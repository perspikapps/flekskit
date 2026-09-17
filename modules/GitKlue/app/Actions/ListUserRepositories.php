<?php

/**
 * ListUserRepositories Action
 *
 * @description Lists the repositories the signed-in user can see on GitHub, so
 *              they can choose which ones to connect to GitKlue.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\GitKlue\Support\GithubUserClient;

class ListUserRepositories
{
    /**
     * Fetch one page of the user's GitHub repositories.
     *
     * @param  User  $user  The signed-in user
     * @param  int  $page  1-indexed page number
     * @return Collection<int, array<string, mixed>>
     */
    public function handle(User $user, int $page = 1, ?string $search = null): Collection
    {
        $repositories = collect(GithubUserClient::for($user)->get('/user/repos', [
            'per_page' => (int) config('gitklue.github.per_page', 100),
            'page' => max(1, $page),
            'sort' => 'pushed',
            'affiliation' => 'owner,collaborator,organization_member',
        ]));

        if (filled($search)) {
            $needle = mb_strtolower($search);
            $repositories = $repositories->filter(
                fn (array $repo) => str_contains(mb_strtolower((string) ($repo['full_name'] ?? '')), $needle)
            );
        }

        return $repositories->map(fn (array $repo) => [
            'id' => $repo['id'] ?? null,
            'owner' => $repo['owner']['login'] ?? null,
            'name' => $repo['name'] ?? null,
            'full_name' => $repo['full_name'] ?? null,
            'private' => (bool) ($repo['private'] ?? false),
            'default_branch' => $repo['default_branch'] ?? null,
            'description' => $repo['description'] ?? null,
            'pushed_at' => $repo['pushed_at'] ?? null,
        ])->values();
    }
}
