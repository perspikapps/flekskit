<?php

/**
 * AuthorizeRepositoryAccess Action
 *
 * @description Server-side gate every repository read passes through. Confirms
 *              the repository belongs to the user and is unlocked - either the
 *              free slot, a purchased slot, or any repository when the user
 *              holds Pro.
 */

namespace Modules\GitKlue\Actions;

use App\Models\User;
use Modules\GitKlue\Enums\Tier;
use Modules\GitKlue\Exceptions\RepositoryLocked;
use Modules\GitKlue\Models\Repo;

class AuthorizeRepositoryAccess
{
    public function __construct(private readonly ResolveUserTier $resolveUserTier) {}

    /**
     * Resolve the user's repository record and assert it is readable.
     *
     * @param  User  $user  The signed-in user
     * @param  string  $owner  GitHub repository owner
     * @param  string  $name  GitHub repository name
     *
     * @throws RepositoryLocked When the repository is unknown or still paywalled
     */
    public function handle(User $user, string $owner, string $name, ?Tier $tier = null): Repo
    {
        $repo = Repo::query()
            ->ownedBy($user)
            ->where('owner', $owner)
            ->where('name', $name)
            ->first();

        if (! $repo) {
            throw new RepositoryLocked("{$owner}/{$name}");
        }

        $tier ??= $this->resolveUserTier->handle($user);

        if (! $repo->isUnlockedFor($tier)) {
            throw new RepositoryLocked($repo->full_name);
        }

        return $repo;
    }
}
